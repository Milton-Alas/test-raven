<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Career;
use App\Support\DuiNitCipher;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CandidateAuthController extends Controller
{
    /**
     * Muestra la vista de login.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Maneja el intento de autenticación.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        // Determina si el login es un email o DUI/NIT
        $isEmail = filter_var($request->login, FILTER_VALIDATE_EMAIL);

        // RNF-09.01: el DUI/NIT se guarda cifrado, así que no se puede comparar
        // contra la columna. Se resuelve el candidato por su índice seguro
        // (HMAC). Para menores de edad, el identificador es el ID de aspirante.
        if (! $isEmail) {
            $candidate = Candidate::findByDuiNit($request->login)
                ?? Candidate::where('id_aspirante', $request->login)->first();

            if (! $candidate
                || ! $candidate->is_active
                || ! Hash::check($request->password, $candidate->password)) {
                throw ValidationException::withMessages([
                    'login' => [trans('auth.failed')],
                ]);
            }

            Auth::guard('candidate')->login($candidate, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended('/instrucciones');
        }

        $credentials = [
            'email' => $request->login,
            'password' => $request->password,
            'is_active' => true, // Solo permitir login a candidatos activos
        ];

        if (Auth::guard('candidate')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Redirigir al dashboard o a la página de instrucciones del test
            return redirect()->intended('/instrucciones');
        }

        throw ValidationException::withMessages([
            'login' => [trans('auth.failed')],
        ]);
    }

    /**
     * Cierra la sesión del candidato.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('candidate')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Muestra la vista de registro.
     */
    public function createRegister(): View
    {
        return view('auth.register', [
            // Solo las carreras activas se ofrecen en el formulario (A1).
            'careers' => Career::active()->orderBy('name')->get(),
        ]);
    }

    /**
     * Maneja el registro de un nuevo candidato.
     */
    public function storeRegister(Request $request): RedirectResponse
    {
        // Simple anti-bot honeypot: the hidden `website` field must be empty.
        if ($request->filled('website')) {
            return back()->withErrors(['throttle' => 'Registro bloqueado: comportamiento sospechoso detectado.'])->withInput();
        }

        // El ID de aspirante identifica a los menores de edad. Se normaliza sin
        // espacios sobrantes para que la unicidad no dependa de ellos.
        $idAspirante = $request->input('id_aspirante');
        $request->merge([
            'id_aspirante' => is_string($idAspirante) ? (trim($idAspirante) ?: null) : $idAspirante,
        ]);

        // A2: la edad y la condición de menor se calculan a partir de la fecha
        // de nacimiento. Los documentos exigidos dependen de esa condición.
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:candidates'],
            // A1: la carrera es obligatoria para los registros nuevos y debe
            // seguir activa en el catálogo (las inactivas se conservan solo para
            // el historial de resultados).
            'career_id' => [
                'required',
                'integer',
                Rule::exists('careers', 'id')->where('is_active', true),
            ],
            'birth_date' => [
                'required',
                'bail',
                'date',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $nacimiento = Carbon::parse($value);

                    if ($nacimiento->isFuture()
                        || $nacimiento->age < 10
                        || $nacimiento->age > 99) {
                        $fail('La fecha de nacimiento debe corresponder a una edad entre 10 y 99 años.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'occupation' => ['required', 'string', 'max:255'],
            'education_level' => ['required', 'string', 'max:255'],
        ]);

        $edad = Carbon::parse($request->input('birth_date'))->age;
        $esMenorDeEdad = $edad < 18;

        // Validación por formato sobre un único campo (ver
        // DuiNitCipher::documentType): 9 dígitos si es DUI, 14 si es NIT. No se
        // exige elegir el tipo: se deduce de la longitud del valor normalizado,
        // porque tras la homologación (D.L. 203/2021) cada persona tiene un solo
        // número de identificación vigente.
        $formatoDuiNit = function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (DuiNitCipher::documentType($value) === null) {
                $fail(
                    'El DUI o NIT no tiene un formato válido: 9 dígitos si es DUI '
                    .'(por ejemplo 05123456-7) o 14 si es NIT (por ejemplo 0614-120387-101-2).'
                );
            }
        };

        $request->validate($esMenorDeEdad
            ? [
                // A2: un menor se identifica con el ID de aspirante; el DUI/NIT
                // queda como dato opcional.
                'dui_nit' => ['nullable', 'string', 'max:255', $formatoDuiNit],
                'id_aspirante' => ['required', 'string', 'max:100', 'unique:candidates,id_aspirante'],
            ]
            : [
                // Un mayor de edad debe identificarse con DUI/NIT.
                'dui_nit' => ['required', 'string', 'max:255', $formatoDuiNit],
                'id_aspirante' => ['nullable', 'string', 'max:100', 'unique:candidates,id_aspirante'],
            ]);

        // RNF-09.01: el DUI/NIT se guarda cifrado, así que la unicidad no puede
        // validarse contra la columna (dos cifrados del mismo valor difieren).
        // Se comprueba contra el índice seguro, que es determinista y permite
        // detectar el duplicado sin descifrar nada.
        if ($request->filled('dui_nit') && Candidate::findByDuiNit($request->input('dui_nit'))) {
            throw ValidationException::withMessages([
                'dui_nit' => ['El campo dui nit ya ha sido registrado.'],
            ]);
        }

        $candidate = Candidate::create([
            'name' => $request->name,
            'email' => $request->email,
            'dui_nit' => $request->input('dui_nit') ?: null,
            'id_aspirante' => $request->input('id_aspirante') ?: null,
            'birth_date' => $request->input('birth_date'),
            'password' => Hash::make($request->password),
            'career_id' => $request->integer('career_id'),
            'age' => $edad,
            'occupation' => $request->occupation,
            'education_level' => $request->education_level,
            'is_active' => true, // Activo por defecto al registrarse
        ]);

        event(new Registered($candidate));

        Auth::guard('candidate')->login($candidate);

        return redirect('/instrucciones');
    }
}
