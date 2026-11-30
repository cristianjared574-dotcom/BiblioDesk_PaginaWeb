<?php
$pagina = 'historia.php';
$titulo = 'Historia de la biblioteca';
$introduccion = 'Conoce la Biblioteca Pública Regional Lic. Benito Pablo Juárez García, en Huejutla de Reyes, Hidalgo.';

$secciones = [
    [
        'titulo' => 'Una biblioteca pública de Huejutla',
        'texto' => 'La biblioteca está a cargo del gobierno municipal de Huejutla de Reyes. Se ubica en avenida Nuevo León, colonia Santa Irene, C. P. 43000, a un costado del auditorio municipal. La Red Nacional de Bibliotecas Públicas la registra como biblioteca regional con el número de colección 2252.',
    ],
    [
        'titulo' => 'Rehabilitación y equipamiento en 2014',
        'texto' => 'La Dirección General de Bibliotecas documentó que en 2014 se rehabilitaron y equiparon las instalaciones de la biblioteca. El trabajo quedó registrado en su Memoria 2013–2018.',
    ],
    [
        'titulo' => 'Lectura y consulta para la comunidad',
        'texto' => 'La biblioteca ofrece préstamo a domicilio, consulta en salas con estantería abierta y actividades para fomentar la lectura. También cuenta con visitas guiadas, servicios digitales y una hemeroteca para consultar publicaciones periódicas.',
    ],
];

$fuentes = [
    'Ficha de la biblioteca en Pymes.org.mx' => 'https://pymes.org.mx/pyme/biblioteca-publica-municipal-licenciado-benito-pablo-juarez-garcia-8ab0f60d.html',
    'Directorio de la Red Nacional de Bibliotecas Públicas' => 'https://dgb.cultura.gob.mx/directorio/ficha.php?idbiblio=1534',
    'Memoria 2013–2018 de la Dirección General de Bibliotecas' => 'https://dgb.cultura.gob.mx/recursos/documentos/informacion_general/201811/MemoriaDGB2013-2018.pdf',
    'Memoria de Hidalgo' => 'https://memoria.culturahidalgo.gob.mx/red-de-bibliotecas-del-estado-de-hidalgo/benito-pablo-juarez-garcia/',
];

$mostrarVolver = true;
require __DIR__ . '/plantilla_informacion.php';
