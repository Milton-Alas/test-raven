# Plan de trabajo en dos personas — Sistema psico-fmocc

Este plan divide los requerimientos pendientes entre **dos personas** (sustituye aquí los
nombres reales) con una regla central: **una persona es dueña de cada archivo**. Así las dos
ramas se pueden desarrollar en paralelo y mergear sin conflictos de Git.

## 0. Estado de partida

- Ya en `main`: baremo UES 2026 (`PercentileTableUESSeeder`), sus rangos diagnósticos
  (`DiagnosticRangeUESSeeder`) y su prueba (`UesBaremoSeederTest`).
- Selector de baremo en tablas y widgets implementado con UES como opción por defecto.
- **Pendiente:** los resultados todavía no guardan `norm_group`; los widgets cuentan
  resultados de ambas normas aunque se filtre la etiqueta del baremo, y el PDF usa el
  baremo por defecto en vez de la norma con que se calculó cada resultado. Se debe cerrar
  y probar esta trazabilidad antes de considerar completa la integración UES.
- Pendiente de este plan: **A1, A2, B1, B2, C1, C2 y C3** del reporte del 30/11/2026.

## 1. Reglas para no generar conflictos

1. **Una rama por persona**, creadas desde el `main` actual:
   - Persona A: `feat/catalogos-carreras-evaluadores`
   - Persona B: `feat/registro-resultados-reportes`
2. **Cada archivo tiene un dueño único** (tabla de la sección 5). Nadie edita archivos del
   otro sin avisar por chat.
3. **Solo la Persona A crea migraciones.** La Persona B no toca `database/migrations/`.
4. **Merge order:** primero entra la migración + modelos + seeders de la Persona A (tarea
   A.1). La Persona B hace `git rebase main` después de ese merge y continúa. Los demás PR
   van en paralelo sobre archivos disjuntos.
5. **PRs pequeños** (una tarea por PR), revisados por la otra persona antes de mergear.
6. **Definition of Done** de cada tarea: pruebas propias en verde, sin romper la suite,
   sin archivos fuera de su propiedad y PR aprobado por el compañero.

## 2. Persona A — Catálogos y datos base (B1, B2 y esquema de A2)

### A.1 (día 1, primera en entrar) — Migraciones, modelos y seeders

- [x] Migración `create_careers_table`: `id` numérico autoincremental como PK (`$table->id()`),
      `name` (único), `is_active` (default `true`), `timestamps`.
- [x] Migración sobre `candidates`:
      - `career_id` nullable para conservar registros históricos + FK a `careers`
        con borrado restringido; índice. El registro nuevo sí exige carrera.
      - `id_aspirante` nullable, único (identificador numérico aceptado para menores).
      - `birth_date` nullable (para calcular la edad/menoría en A2).
      - `dui_nit` pasa a **nullable** (los menores no lo tienen).
- [x] Migración sobre `test_results`: agregar `norm_group`; los resultados existentes se
      deben etiquetar con la norma con que realmente se calcularon. Confirmación del equipo:
      todos los resultados actuales fueron calculados con UES. La migración correctiva debe
      asignarles `ues_2026` y dejar esa norma como default; Persona B también guardará el valor
      explícitamente en cada resultado nuevo.
- [x] `app/Models/Career.php` (`HasFactory`, `is_active` cast, scope `active()`,
      relación `candidates()`).
- [x] `app/Models/Candidate.php`: agregar a `$fillable` `career_id`, `id_aspirante`,
      `birth_date`; relación `career()`; accessor `is_minor` (o método de cálculo).
- [x] `database/seeders/CareerSeeder.php` con las 19 carreras y códigos oficiales recibidos;
      se llama desde `DatabaseSeeder`.
- [x] Pruebas automatizadas de migración, relación `career()`, cálculo de `isMinor()` y seeder
      del catálogo en `tests/Feature/CareerResourceTest.php`. La ejecución de
      `migrate:fresh --seed` en MySQL de desarrollo terminó correctamente.

### A.2 (día 1–2) — B1 Gestión de carreras con borrado lógico

- [x] `app/Filament/Resources/Careers/CareerResource.php` + `Tables/CareersTable.php` +
      `Schemas/CareerForm.php` + páginas.
- [x] Agregar, corregir nombre y cambiar estado (`is_active`). Las acciones de activar o
      desactivar abren confirmación; "Eliminar" **desactiva** (no borra) y se oculta el
      borrado físico. El estado no se cambia desde el formulario de edición.
- [x] Pruebas automatizadas de CRUD, activación/desactivación y permisos por rol en
      `tests/Feature/CareerResourceTest.php`.

### A.3 (día 2) — B2 Gestión de encargados con rol `evaluador`

- [x] Decisión confirmada: reutilizar las cuentas existentes `users` con rol `evaluador`;
      no crear tabla `encargados` ni otro rol.
- [x] Ajustar `UserResource`, `UserForm` y `UsersTable` para que el administrador pueda
      localizar y gestionar claramente las cuentas `evaluador` (crear, editar, cambiar
      estado). Solo `admin` administra estas cuentas; `evaluador` sigue en consulta según
      la matriz existente.
- [x] Para retirar un encargado, desactivar `is_active` y conservar la cuenta/auditoría;
      pedir confirmación en un modal y ocultar el borrado físico individual y masivo.
      Un usuario no puede desactivar su propia cuenta.
- [x] Pruebas automatizadas: admin puede gestionar evaluadores, reporter/evaluador no pueden
      administrar usuarios y un evaluador inactivo no puede entrar al panel
      (`tests/Feature/CareerResourceTest.php` y `tests/Feature/PanelRolePermissionsTest.php`).

## 3. Persona B — Registro, aptitud y reportes (A1, A2, C1, C2, C3)

> Depende del PR A.1 (columnas `career_id`, `id_aspirante`, `birth_date` y `test_results.norm_group`).
> Mientras A.1 no entre, empezar por C1 y por los cambios de presentación que no requieran
> todavía consultar resultados separados por norma.

### B.1 (día 1, en paralelo) — C1 APTO / NO APTO

- [x] `app/Models/TestResult.php`: constant `APTO_DESDE_PERCENTIL` (50), accessor
      `is_apto` (`percentile >= 50`) y `apto_label` ("APTO" / "NO APTO" / "SIN CLASIFICAR"
      si no hay percentil).
- [x] Mostrar la condición en `TestResultsTable`, `TestResultResource`,
      `CandidatesTable` y `CandidateResource` (columna/badge).
- [x] Pruebas de frontera y de visualización en `tests/Feature/CandidateAptitudeTest.php`:
      50 → APTO, 49 → NO APTO, `null` → SIN CLASIFICAR.

### B.2 (día 2) — A1 Selección de carrera en el registro

- [x] `resources/views/auth/register.blade.php`: `<select name="career_id">` cargado desde
      `Career::active()->orderBy('name')`; se pasa desde `CandidateAuthController::createRegister`.
- [x] Validación `career_id => required` + `Rule::exists('careers', 'id')->where('is_active', true)`
      y guardado en `candidates.career_id`.
- [x] Pruebas en `tests/Feature/CandidateRegistrationTest.php`: se listan solo activas, se guarda
      la carrera, y se rechazan carrera ausente, inactiva o inexistente. Se actualizó
      `CandidateRegistrationThrottleTest` para enviar una carrera válida.

### B.3 (día 2–3) — A2 Identificación de menores

- [x] Formulario: el campo "Edad" se reemplazó por **fecha de nacimiento**; la edad y la
      condición de menor se calculan en servidor y en vivo con JS (`actualizarIdentificacion()`).
- [x] Si es menor: se oculta y deshabilita DUI/NIT y se exige `id_aspirante`; si es mayor:
      se exige DUI/NIT y `id_aspirante` queda opcional.
- [x] `CandidateAuthController::storeRegister`: validación condicional y guardado de
      `birth_date`, `age`, `dui_nit` e `id_aspirante`; el login acepta también `id_aspirante`.
      Se ajustó el limitador `register` para identificar por DUI/NIT **o** ID de aspirante.
- [x] Pruebas en `tests/Feature/CandidateRegistrationTest.php`: menor sin DUI/NIT se registra
      con `id_aspirante`; menor sin ID falla; mayor sin DUI/NIT falla; duplicado de
      `id_aspirante` se rechaza; fecha fuera de rango se rechaza; login de menor por
      `id_aspirante`. Se actualizaron los payloads de las pruebas de registro existentes.

### B.4 (día 3) — C2 Carrera en resultados

- [x] `TestResult` guarda la carrera como snapshot (`career_id`) al calcularse en
      `ResultCalculatorService`; el accessor `career_name` usa el snapshot y, para
      resultados anteriores, la carrera actual del candidato.
- [x] Carrera visible en `TestResultsTable`, `TestResultResource`, `CandidatesTable`,
      `CandidateResource` y en el PDF individual (`reports/raven-result`).
- [x] Pruebas en `tests/Feature/CareerResultReportsTest.php`: el calculador guarda la
      carrera, se ve en tabla/detalle de resultados y candidatos, en el informe y en la
      exportación; fallback para resultados sin snapshot.

### B.5 (día 3–4) — C3 Reportes individuales y listados por carrera

**Implementación:** extender el `TestResultResource` y su tabla `TestResultsTable`. No crear
una página nueva bajo `app/Filament/Pages/`: el recurso ya lista resultados y concentra sus
filtros, exportación Excel/CSV, permisos por rol y auditoría en `activity_logs`. Reutilizarlo
evita duplicar esas reglas en otra pantalla.

- [x] El PDF individual existente muestra la carrera aplicada, leída del snapshot
      `test_results.career_id` (B4).
- [x] Completar el PDF individual `resources/views/reports/raven-result.blade.php` con la
      condición APTO/NO APTO (badge "Condición" en el cuadro de diagnóstico).
- [x] Añadir a `TestResultsTable` un filtro de carrera basado en el snapshot del resultado.
      Sin filtro se muestra/exporta el consolidado general; al seleccionar carrera se
      muestran/exportan solo sus resultados.
- [x] La exportación Excel/CSV existente (`pxlrbt/filament-excel`, `fromTable`) respeta el
      filtro activo y contiene la carrera. El consolidado general es la tabla sin filtro.
- [x] Acción `pdf_listado` en `TestResultsTable`: con filtro genera el listado de esa
      carrera; sin filtro, el consolidado general agrupado por carrera. Vista
      `resources/views/reports/raven-results-listing.blade.php`; los datos salen de la
      consulta filtrada del `TestResultResource`.
- [x] Autorización conservada: `admin` y `reporter` ven el listado PDF; `evaluador` conserva
      solo consulta y PDF individual. La exportación PDF se registra con `ActivityLogService`
      (`report_scope`, `career_id`, `results_count`, `result_ids`).
- [x] Pruebas en `tests/Feature/CareerResultReportsTest.php`: filtro por carrera y sin
      filtro, snapshot histórico, PDF individual (carrera, condición e identificación de
      menor), vista del listado, PDF consolidado/por carrera, Excel con filtro, permisos por
      rol y registro en `activity_logs`.

### B.6 (antes del cierre) — Trazabilidad y pruebas de normas

- [ ] Persona A agrega una migración correctiva para actualizar a `ues_2026` los resultados
      existentes y establecer `ues_2026` como default de `test_results.norm_group`. La
      migración inicial ya se aplicó en desarrollo con default `montevideo`, por lo que no se
      debe limitar el ajuste a editar aquella migración.
- [ ] `app/Services/ResultCalculatorService.php`: para todos los cálculos nuevos, usar
      `ues_2026` por defecto tanto al buscar percentil como rango diagnóstico y guardar ese
      `norm_group` en `TestResult`.
- [ ] PDF individual: resolver la interpretación con el `norm_group` y el percentil del
      resultado; no con el baremo seleccionado por defecto ni solo con `range_number`.
- [ ] Widgets `DiagnosticDistributionWidget` y `ResultsChartWidget`: empezar en UES,
      filtrar filas, conteos y denominador por el mismo `norm_group`; representar los
      subrangos por intervalo de percentil para no combinar II+/II o IV/IV- bajo una etiqueta.
      Si se selecciona Montevideo, no mezclar sus rangos con resultados UES; actualmente el
      equipo confirma que no hay resultados históricos Montevideo.
- [ ] Pruebas: los resultados existentes quedan etiquetados `ues_2026`; un cálculo nuevo sin
      norma explícita produce resultado `ues_2026`; el PDF y los widgets usan la norma guardada
      sin mezclar conteos, intervalos ni porcentajes. Probar consultas Montevideo con registros
      de prueba aislados, sin suponer que existen resultados Montevideo en la base actual.

## 4. Dependencias y calendario sugerido

| Momento | Persona A | Persona B |
|---|---|---|
| Día 1 mañana | **A.1** migraciones + modelos base (**PR #1, entra primero**) | **B.1** C1 APTO, en archivos propios |
| Día 1 tarde | A.2 B1 carreras (CRUD) | Rebase de A.1 + B.2 selección de carrera |
| Día 2 | A.3 B2 gestión de cuentas `evaluador` | B.3 A2 menores |
| Día 3 | Revisión de permisos + README | B.4 C2 carrera en resultados + B.5 condición en PDF individual y filtro |
| Día 4 | Soporte + manual | B.5 listados agrupados/exportaciones; B.6 normas |
| Cierre | QA integrado y revisión de permisos | QA integrado y pruebas de norma/resultados/reportes |

Si se atrasa A.1, B.1 sigue en paralelo; el resto de B queda bloqueado hasta el merge de A.1.

## 5. Archivos con dueño único

| Zona | Dueño |
|---|---|
| `database/migrations/` (nuevas; incluye `test_results.norm_group`) | A |
| `app/Models/Career.php`, `app/Models/Candidate.php`, `app/Models/User.php` | A |
| `database/seeders/**` (incluye `DatabaseSeeder.php`) | A |
| `app/Filament/Resources/Careers/**`, `app/Filament/Resources/Users/**` | A |
| `README.md` | A (al cierre) |
| `app/Http/Controllers/CandidateAuthController.php` | B |
| `resources/views/auth/**` | B |
| `app/Models/TestResult.php`, `app/Services/ResultCalculatorService.php` | B |
| `app/Filament/Resources/TestResults/**` (incluye reportes) y `app/Filament/Resources/Candidates/**` | B |
| `app/Filament/Widgets/DiagnosticDistributionWidget.php`, `ResultsChartWidget.php` | B |
| `resources/views/reports/**` | B |
| `routes/web.php` | B |
| `manual-usuario.typ` | B (al cierre) |
| `tests/Feature/CareerResourceTest.php`, `PanelRolePermissionsTest.php` | A |
| Nuevos tests `CandidateRegistrationTest.php`, `CandidateAptitudeTest.php`, `ResultNormGroupTest.php`, `CareerResultReportsTest.php` | B |

No se tocan sin coordinar: `app/Providers/Filament/AdminPanelProvider.php` (los recursos se
descubren solos), `composer.json`, `phpunit.xml`, `tests/bootstrap.php`.

## 6. Puntos a confirmar con el equipo

- [x] B2: usar cuentas `users` con rol `evaluador`; no crear tabla `encargados`.
- [x] C3: PDF y Excel, por carrera y consolidado general.
- [x] A2: `id_aspirante` es el identificador aceptado para menores.
- [x] La carrera es obligatoria para nuevos registros; `career_id` puede quedar nullable
      en filas históricas existentes.
- [x] Todos los resultados actuales son UES; la migración correctiva debe asignarles
      `ues_2026`, y los cálculos nuevos también deben guardar esa norma por defecto.

## 7. Notas operativas

- Correr la suite con `php artisan test`. Si el shell exporta `RETENCION_*_DIAS=0`, aparecen
  3 falsos rojos en `Rnf09RetentionTest`; desactivar esas variables antes de correr.
- `tests/Feature/ExampleTest.php` es el test de ejemplo de Laravel (espera 200 en `/` y la
  app redirige a login): es el único rojo conocido desde antes. Se puede actualizar a
  `assertRedirect('/login')` en un PR aparte cuando se quiera dejar la suite 100 % verde.
