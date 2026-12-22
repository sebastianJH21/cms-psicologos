<?php

// Tabla de reglas de los festivos de Colombia. Ver CLAUDE.md ("Festivos de
// Colombia") para el procedimiento a seguir cuando cambie la ley.
//
// tipo:
//   - fijo: siempre en mes/dia, nunca se traslada.
//   - pasa_lunes: mes/dia, se traslada al lunes siguiente si no cae en lunes
//     (Ley 51 de 1983, "Ley Emiliani").
//   - pascua: fecha = Pascua + offset (días). pasa_lunes (bool) indica si,
//     además, esa fecha se traslada al lunes siguiente cuando no cae en lunes.
return [
    'reglas' => [
        ['nombre' => 'Año Nuevo', 'tipo' => 'fijo', 'mes' => 1, 'dia' => 1, 'norma' => 'Art. 177 CST'],
        ['nombre' => 'Día del Trabajo', 'tipo' => 'fijo', 'mes' => 5, 'dia' => 1, 'norma' => 'Art. 177 CST'],
        ['nombre' => 'Día de la Independencia', 'tipo' => 'fijo', 'mes' => 7, 'dia' => 20, 'norma' => 'Art. 177 CST'],
        ['nombre' => 'Batalla de Boyacá', 'tipo' => 'fijo', 'mes' => 8, 'dia' => 7, 'norma' => 'Art. 177 CST'],
        ['nombre' => 'Inmaculada Concepción', 'tipo' => 'fijo', 'mes' => 12, 'dia' => 8, 'norma' => 'Art. 177 CST'],
        ['nombre' => 'Navidad', 'tipo' => 'fijo', 'mes' => 12, 'dia' => 25, 'norma' => 'Art. 177 CST'],

        ['nombre' => 'Jueves Santo', 'tipo' => 'pascua', 'offset' => -3, 'pasa_lunes' => false, 'norma' => 'Art. 177 CST'],
        ['nombre' => 'Viernes Santo', 'tipo' => 'pascua', 'offset' => -2, 'pasa_lunes' => false, 'norma' => 'Art. 177 CST'],

        ['nombre' => 'Reyes Magos', 'tipo' => 'pasa_lunes', 'mes' => 1, 'dia' => 6, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],
        ['nombre' => 'San José', 'tipo' => 'pasa_lunes', 'mes' => 3, 'dia' => 19, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],
        ['nombre' => 'San Pedro y San Pablo', 'tipo' => 'pasa_lunes', 'mes' => 6, 'dia' => 29, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],
        [
            'nombre' => 'Nuestra Señora del Rosario de Chiquinquirá',
            'tipo' => 'pasa_lunes',
            'mes' => 7,
            'dia' => 9,
            'desde' => 2026,
            'norma' => 'Ley 2578 de 2026 (en vigor desde el 2 de junio de 2026), trasladable por la Ley 51 de 1983 — demanda de inconstitucionalidad pendiente',
        ],
        ['nombre' => 'Asunción de la Virgen', 'tipo' => 'pasa_lunes', 'mes' => 8, 'dia' => 15, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],
        ['nombre' => 'Día de la Raza', 'tipo' => 'pasa_lunes', 'mes' => 10, 'dia' => 12, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],
        ['nombre' => 'Todos los Santos', 'tipo' => 'pasa_lunes', 'mes' => 11, 'dia' => 1, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],
        ['nombre' => 'Independencia de Cartagena', 'tipo' => 'pasa_lunes', 'mes' => 11, 'dia' => 11, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],

        ['nombre' => 'Ascensión del Señor', 'tipo' => 'pascua', 'offset' => 39, 'pasa_lunes' => true, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],
        ['nombre' => 'Corpus Christi', 'tipo' => 'pascua', 'offset' => 60, 'pasa_lunes' => true, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],
        ['nombre' => 'Sagrado Corazón de Jesús', 'tipo' => 'pascua', 'offset' => 68, 'pasa_lunes' => true, 'norma' => 'Ley 51 de 1983 (Ley Emiliani)'],
    ],
];
