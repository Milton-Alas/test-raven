<?php

namespace Database\Seeders;

use App\Models\Career;
use Illuminate\Database\Seeder;

class CareerSeeder extends Seeder
{
    public function run(): void
    {
        $careers = [
            ['L10405', 'Licenciatura en Filosofía', 'Departamento de Filosofía'],
            ['L10406', 'Licenciatura en Sociología', 'Escuela de Ciencias Sociales'],
            ['L10438', 'Licenciatura en Historia', 'Escuela de Ciencias Sociales'],
            ['L10439', 'Licenciatura en Trabajo Social', 'Escuela de Ciencias Sociales'],
            ['L10440', 'Licenciatura en Antropología Sociocultural', 'Escuela de Ciencias Sociales'],
            ['L10407', 'Licenciatura en Psicología', 'Departamento de Psicología'],
            ['L10408', 'Licenciatura en Letras', 'Departamento de Letras'],
            ['L10441', 'Licenciatura en Biblioteconomía y Gestión de la Información', 'Departamento de Letras'],
            ['T10454', 'Técnico en Bibliotecología', 'Departamento de Letras'],
            ['P10429', 'Profesorado en Lenguaje y Literatura para Tercer Ciclo de Educación Básica y Educación Media', 'Departamento de Letras'],
            ['L10409', 'Licenciatura en Periodismo', 'Departamento de Periodismo'],
            ['L10415', 'Licenciatura en Enseñanza de Inglés, modalidad a distancia', 'Departamento de Idiomas'],
            ['L10452SP', 'Licenciatura en Educación con Especialidad en Entornos Virtuales para el aprendizaje', 'Departamento de Educación'],
            ['L10450SP', 'Licenciatura en Educación con Especialidad en Administración y Gestión Educativa', 'Departamento de Educación'],
            ['L10454SP', 'Licenciatura en Ciencias Aplicadas al Deporte, Educación Física y Recreación', 'Departamento de Educación'],
            ['L10433', 'Licenciatura en Artes Plásticas, Opción Cerámica', 'Escuela de Artes Plásticas'],
            ['L10434', 'Licenciatura en Artes Plásticas, Opción Diseño Gráfico', 'Escuela de Artes Plásticas'],
            ['L10435', 'Licenciatura en Artes Plásticas, Opción Escultura', 'Escuela de Artes Plásticas'],
            ['L10436', 'Licenciatura en Artes Plásticas, Opción Pintura', 'Escuela de Artes Plásticas'],
        ];

        foreach ($careers as [$code, $name, $department]) {
            Career::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'department' => $department,
                    'is_active' => true,
                ]
            );
        }
    }
}
