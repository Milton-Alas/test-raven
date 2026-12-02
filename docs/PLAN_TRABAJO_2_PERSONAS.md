# Plan de trabajo en dos personas — Sistema psico-fmocc

Este plan divide los requerimientos pendientes entre **dos personas** (sustituye aquí los
nombres reales) con una regla central: **una persona es dueña de cada archivo**. Así las dos
ramas se pueden desarrollar en paralelo y mergear sin conflictos de Git.

## 0. Estado de partida

- Ya en `main`: baremo UES 2026 (`PercentileTableUESSeeder`), sus rangos diagnósticos
  (`DiagnosticRangeUESSeeder`) y su prueba (`UesBaremoSeederTest`).
- Selector de baremo en el panel (UES por defecto) implementado: filtros en
  `DiagnosticRangesTable` y `PercentileTablesTable`, selector en
  `DiagnosticDistributionWidget` / `ResultsChartWidget` y filtro en el PDF de resultados.
- Pendiente de este plan: **A1, A2, B1, B2, C1, C2 y C3** del reporte del 30/11/2026.

## 1. Reglas para no generar conflictos

1. **Una rama por persona**, creadas desde el `main` actual:
   - Persona A: `feat/catalogos-careers-encargados`
   - Persona B: `feat/registro-aptos-reportes`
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

- [ ] Migración `create_careers_table`: `name` (único), `is_active` (default `true`),
      `timestamps`.
- [ ] Migración sobre `candidates`:
      - `career_id` nullable + FK a `careers` (`nullOnDelete`), índice.
      - `id_aspirante` nullable, único (identificador de menores, confirmado por el equipo).
      - `birth_date` nullable (para calcular la edad/menoría en A2).
      - `dui_nit` pasa a **nullable** (los menores no lo tienen).
- [ ] `app/Models/Career.php` (`HasFactory`, `is_active` cast, scope `active()`,
      relación `candidates()`).
- [ ] `app/Models/Candidate.php`: agregar a `$fillable` `career_id`, `id_aspirante`,
      `birth_date`; relación `career()`; accessor `is_minor` (o método de cálculo).
- [ ] `database/seeders/CareerSeeder.php` con las carreras iniciales + llamada en
      `DatabaseSeeder`.
- [ ] Pruebas: migración crea columnas, seeder carga carreras, `career()` y `is_minor`
      funcionan.

### A.2 (día 1–2) — B1 Gestión de carreras con borrado lógico

- [ ] `app/Filament/Resources/Careers/CareerResource.php` + `Tables/CareersTable.php` +
      `Schemas/CareerForm.php` + páginas.
- [ ] Agregar, corregir nombre y cambiar estado (`is_active`). El botón "Eliminar"
      **desactiva** (no borra): la acción de borrado lógico cambia `is_active = false`
      (y se oculta la acción de delete real).
- [ ] Pruebas: CRUD, "eliminar" deja el registro inactivo, las inactivas no aparecen en
      el formulario de registro (scope `active()`).

### A.3 (día 2–3) — B2 Gestión de encargados de la prueba

- [ ] Decisión propuesta (confirmar con el equipo): tabla **`encargados`** nueva
      (`name`, `email`, `phone`/`cargo` opcional, `is_active`, timestamps) con **borrado
      lógico** igual que carreras. Alternativa: reutilizar usuarios con rol `evaluador`.
- [ ] `app/Models/Encargado.php`, migración, seeder, `EncargadoResource` (CRUD + borrado
      lógico).
- [ ] Pruebas: CRUD y borrado lógico.

## 3. Persona B — Registro, aptitud y reportes (A1, A2, C1, C2, C3)

> Depende del PR A.1 (columnas `career_id`, `id_aspirante`, `birth_date`). Mientras A.1
> no entre, empezar por C1 (no depende de la base nueva).

### B.1 (día 1, en paralelo) — C1 APTO / NO APTO

- [ ] `app/Models/TestResult.php`: accessor `is_apto` (`percentile >= 50`) y
      `apto_label` ("APTO" / "NO APTO" / "SIN CLASIFICAR" si no hay percentil).
- [ ] Mostrar la condición en `TestResultsTable`, `TestResultResource` y
      `CandidatesTable/CandidateResource` (columna/badge).
- [ ] Pruebas de frontera: 50 → APTO, 49 → NO APTO, `null` → sin clasificar.

### B.2 (día 2) — A1 Selección de carrera en el registro

- [ ] `resources/views/auth/register.blade.php`: `<select name="career_id">` cargado desde
      `Career::active()->orderBy('name')`; se pasa desde `CandidateAuthController::createRegister`.
- [ ] Validación `career_id => required|exists:careers,id` (solo activas) y guardado.
- [ ] Pruebas: se listan solo activas, se guarda la carrera, una carrera inactiva se rechaza.

### B.3 (día 2–3) — A2 Identificación de menores

- [ ] Formulario: reemplazar el campo "Edad" por **fecha de nacimiento**; calcular la
      edad y el booleano "es menor" en servidor y, si es posible, en vivo con JS.
- [ ] Si es menor: ocultar y quitar `required` de DUI/NIT, mostrar y exigir
      `id_aspirante`; si es mayor: exigir DUI/NIT y tratar `id_aspirante` como opcional.
- [ ] `CandidateAuthController::storeRegister`: validación condicional y guardado;
      login sigue funcionando (email/DUI/nit y, si aplica, `id_aspirante`).
- [ ] Pruebas: menor sin DUI/NIT se registra con `id_aspirante`; mayor sin DUI/NIT falla;
      duplicados de `id_aspirante` se rechazan.

### B.4 (día 3) — C2 Carrera en resultados

- [ ] Mostrar `candidate.career.name` en `TestResultsTable`, `TestResultResource`,
      `CandidatesTable` y en el PDF individual.
- [ ] Pruebas: el resultado muestra la carrera del aspirante.

### B.5 (día 3–4) — C3 Reportes individuales y por carrera

- [ ] PDF individual: actualizar `resources/views/reports/raven-result.blade.php` con
      carrera y condición APTO/NO APTO.
- [ ] Listado completo **dividido por carrera**: página de Filament (nueva, en
      `app/Filament/Pages/`) con selector de carrera que muestre/exporte los resultados de
      esa carrera.
- [ ] Exportar PDF y Excel del listado por carrera (usar `pxlrbt/filament-excel` ya
      instalado; el PDF reutiliza el layout del informe).
- [ ] Pruebas: el listado filtra por carrera y los exportadores generan archivo.

## 4. Dependencias y calendario sugerido

| Momento | Persona A | Persona B |
|---|---|---|
| Día 1 mañana | **A.1** migraciones + modelos + seeders (**PR #1, entra primero**) | **B.1** C1 APTO |
| Día 1 tarde | A.2 B1 carreras (CRUD) | Rebase de A.1 + B.2 A1 carrera en registro |
| Día 2 | A.3 B2 encargados | B.3 A2 menores |
| Día 3 | Revisión/soporte + README | B.4 C2 carrera en resultados + B.5 inicio PDF |
| Día 4 | Soporte + manual | B.5 listado por carrera + Excel |
| Cierre | QA integrado, `php artisan test`, README/manual | QA integrado, `php artisan test`, manual |

Si se atrasa A.1, B.1 sigue en paralelo; el resto de B queda bloqueado hasta el merge de A.1.

## 5. Archivos con dueño único

| Zona | Dueño |
|---|---|
| `database/migrations/` (nuevas) | A |
| `app/Models/Career.php`, `app/Models/Encargado.php`, `app/Models/Candidate.php` | A |
| `database/seeders/**` (incluye `DatabaseSeeder.php`) | A |
| `app/Filament/Resources/Careers/**`, `app/Filament/Resources/Encargados/**` | A |
| `README.md` | A (al cierre) |
| `app/Http/Controllers/CandidateAuthController.php` | B |
| `resources/views/auth/**` | B |
| `app/Models/TestResult.php` | B |
| `app/Filament/Resources/TestResults/**`, `app/Filament/Resources/Candidates/**` | B |
| `app/Filament/Pages/**` (nuevas) | B |
| `resources/views/reports/**` | B |
| `routes/web.php` | B |
| `manual-usuario.typ` | B (al cierre) |

No se tocan sin coordinar: `app/Providers/Filament/AdminPanelProvider.php` (los recursos se
descubren solos), `composer.json`, `phpunit.xml`, `tests/bootstrap.php`.

## 6. Puntos a confirmar con el equipo

- [ ] B2: ¿los encargados son una tabla nueva o usuarios con rol `evaluador`? Propuesta:
      tabla nueva con borrado lógico (consistente con B1).
- [ ] C3: confirmado PDF **y** Excel; además del listado por carrera, ¿se necesita un
      consolidado general?
- [ ] A2: `id_aspirante` queda confirmado como identificador de menores (ya definido).
- [ ] ¿La carrera del aspirante es obligatoria para todos o solo para nuevos registros?

## 7. Notas operativas

- Correr la suite con `php artisan test`. Si el shell exporta `RETENCION_*_DIAS=0`, aparecen
  3 falsos rojos en `Rnf09RetentionTest`; desactivar esas variables antes de correr.
- `tests/Feature/ExampleTest.php` es el test de ejemplo de Laravel (espera 200 en `/` y la
  app redirige a login): es el único rojo conocido desde antes. Se puede actualizar a
  `assertRedirect('/login')` en un PR aparte cuando se quiera dejar la suite 100 % verde.
