<?php
$pagina = 'objetivos.php';
$titulo = 'Objetivos';
$introduccion = 'Propuesta del proyecto académico BiblioDesk, basada en los servicios de la biblioteca.';

$secciones = [
    [
        'titulo' => 'Facilitar la consulta y el préstamo',
        'texto' => 'Orientar a los lectores para que encuentren materiales en el catálogo, las salas y la hemeroteca, y conozcan cómo solicitar un préstamo a domicilio.',
    ],
    [
        'titulo' => 'Fomentar el hábito de la lectura',
        'texto' => 'Invitar a la comunidad a participar en actividades de lectura y visitas guiadas para que conozca las colecciones y los servicios disponibles.',
    ],
    [
        'titulo' => 'Conservar y organizar las colecciones',
        'texto' => 'Promover el cuidado de libros y publicaciones periódicas, y mantener su clasificación para facilitar la búsqueda y consulta.',
    ],
    [
        'titulo' => 'Dar a conocer los servicios digitales',
        'texto' => 'Difundir el catálogo en línea y orientar a los lectores sobre el módulo de servicios digitales de la biblioteca.',
    ],
];

$mostrarVolver = true;
require __DIR__ . '/plantilla_informacion.php';
