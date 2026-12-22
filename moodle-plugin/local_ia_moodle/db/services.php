<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ia_update_section' => [
        'classname'    => 'local_ia_moodle\external\course_builder',
        'methodname'   => 'update_section',
        'description'  => 'Actualiza el nombre y resumen HTML de una sección/tema en un curso.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:update',
    ],
    'local_ia_add_label' => [
        'classname'    => 'local_ia_moodle\external\course_builder',
        'methodname'   => 'add_label',
        'description'  => 'Agrega una etiqueta (bloque de texto/HTML) dentro de un tema del curso.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities, mod/label:addinstance',
    ],
    'local_ia_add_page' => [
        'classname'    => 'local_ia_moodle\external\course_builder',
        'methodname'   => 'add_page',
        'description'  => 'Crea una página de contenido didáctico dentro de un tema del curso.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities, mod/page:addinstance',
    ],
    'local_ia_add_url' => [
        'classname'    => 'local_ia_moodle\external\course_builder',
        'methodname'   => 'add_url',
        'description'  => 'Agrega un recurso URL dentro de un tema del curso.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities, mod/url:addinstance',
    ],
    'local_ia_create_assignment' => [
        'classname'    => 'local_ia_moodle\external\course_builder',
        'methodname'   => 'create_assignment',
        'description'  => 'Crea una tarea evaluable (mod_assign) dentro de un tema del curso.',
        'type'         => 'write',
        'capabilities' => 'moodle/course:manageactivities, mod/assign:addinstance',
    ],
];

$services = [
    'Asistente IA Institucional' => [
        'shortname'          => 'asistente_ia_institucional',
        'enabled'            => 1,
        'restrictedusers'    => 0,
        'downloadfiles'      => 1,
        'uploadfiles'        => 1,
        'functions'          => [
            'core_webservice_get_site_info',
            'core_enrol_get_users_courses',
            'core_course_get_courses_by_field',
            'core_course_get_categories',
            'core_course_get_contents',
            'core_course_create_courses',
            'core_course_update_courses',
            'core_courseformat_update_course',
            'mod_assign_get_assignments',
            'mod_assign_get_submissions',
            'mod_assign_save_grade',
            'mod_forum_get_forums_by_courses',
            'mod_forum_add_discussion',
            'local_ia_update_section',
            'local_ia_add_label',
            'local_ia_add_page',
            'local_ia_add_url',
            'local_ia_create_assignment',
        ],
    ],
];
