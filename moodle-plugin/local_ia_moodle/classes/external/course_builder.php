<?php

namespace local_ia_moodle\external;

use context_course;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use moodle_exception;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');

class course_builder extends external_api
{
    public static function update_section_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid'   => new external_value(PARAM_INT, 'ID del curso'),
            'sectionnum' => new external_value(PARAM_INT, 'Número de sección/tema (0, 1, 2...)'),
            'name'       => new external_value(PARAM_TEXT, 'Nuevo nombre de la sección', VALUE_DEFAULT, null),
            'summary'    => new external_value(PARAM_RAW, 'Nuevo resumen HTML de la sección', VALUE_DEFAULT, null),
        ]);
    }

    public static function update_section(int $courseid, int $sectionnum, ?string $name = null, ?string $summary = null): array
    {
        global $DB;

        $params = self::validate_parameters(self::update_section_parameters(), [
            'courseid' => $courseid, 'sectionnum' => $sectionnum, 'name' => $name, 'summary' => $summary,
        ]);

        $course = get_course($params['courseid']);
        $context = context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:update', $context);

        $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $params['sectionnum']]);
        if (! $section) {
            $section = course_create_section($course, $params['sectionnum']);
        }

        $data = [];
        if ($params['name'] !== null) {
            $data['name'] = $params['name'];
        }
        if ($params['summary'] !== null) {
            $data['summary'] = $params['summary'];
            $data['summaryformat'] = FORMAT_HTML;
        }

        if ($data !== []) {
            course_update_section($course, $section, $data);
        }

        return ['sectionid' => (int) $section->id, 'sectionnum' => (int) $section->section, 'updated' => true];
    }

    public static function update_section_returns(): external_single_structure
    {
        return new external_single_structure([
            'sectionid'  => new external_value(PARAM_INT, 'ID de la sección'),
            'sectionnum' => new external_value(PARAM_INT, 'Número de sección'),
            'updated'    => new external_value(PARAM_BOOL, 'Estado de actualización'),
        ]);
    }

    public static function add_label_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid'   => new external_value(PARAM_INT, 'ID del curso'),
            'sectionnum' => new external_value(PARAM_INT, 'Número de tema/sección'),
            'intro'      => new external_value(PARAM_RAW, 'Contenido HTML de la etiqueta'),
        ]);
    }

    public static function add_label(int $courseid, int $sectionnum, string $intro): array
    {
        $params = self::validate_parameters(self::add_label_parameters(), [
            'courseid' => $courseid, 'sectionnum' => $sectionnum, 'intro' => $intro,
        ]);

        [$course, $module] = self::prepare_module($params['courseid'], 'label', 'mod/label:addinstance');

        $info = new stdClass();
        $info->modulename = 'label';
        $info->module = $module->id;
        $info->section = $params['sectionnum'];
        $info->visible = 1;
        $info->intro = $params['intro'];
        $info->introformat = FORMAT_HTML;

        $created = add_moduleinfo($info, $course);

        return ['cmid' => (int) $created->coursemodule, 'instanceid' => (int) $created->instance, 'module' => 'label'];
    }

    public static function add_label_returns(): external_single_structure
    {
        return self::module_returns();
    }

    public static function add_page_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid'   => new external_value(PARAM_INT, 'ID del curso'),
            'sectionnum' => new external_value(PARAM_INT, 'Número de tema/sección'),
            'name'       => new external_value(PARAM_TEXT, 'Título de la página'),
            'content'    => new external_value(PARAM_RAW, 'Contenido HTML de la página'),
            'intro'      => new external_value(PARAM_RAW, 'Descripción opcional', VALUE_DEFAULT, ''),
        ]);
    }

    public static function add_page(int $courseid, int $sectionnum, string $name, string $content, string $intro = ''): array
    {
        $params = self::validate_parameters(self::add_page_parameters(), [
            'courseid' => $courseid, 'sectionnum' => $sectionnum, 'name' => $name, 'content' => $content, 'intro' => $intro,
        ]);

        [$course, $module] = self::prepare_module($params['courseid'], 'page', 'mod/page:addinstance');

        $info = new stdClass();
        $info->modulename = 'page';
        $info->module = $module->id;
        $info->section = $params['sectionnum'];
        $info->visible = 1;
        $info->name = $params['name'];
        $info->intro = $params['intro'];
        $info->introformat = FORMAT_HTML;
        $info->content = $params['content'];
        $info->contentformat = FORMAT_HTML;
        $info->display = 5;
        $info->printintro = 0;
        $info->printlastmodified = 1;

        $created = add_moduleinfo($info, $course);

        return ['cmid' => (int) $created->coursemodule, 'instanceid' => (int) $created->instance, 'module' => 'page'];
    }

    public static function add_page_returns(): external_single_structure
    {
        return self::module_returns();
    }

    public static function add_url_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid'    => new external_value(PARAM_INT, 'ID del curso'),
            'sectionnum'  => new external_value(PARAM_INT, 'Número de tema/sección'),
            'name'        => new external_value(PARAM_TEXT, 'Título del recurso URL'),
            'externalurl' => new external_value(PARAM_URL, 'URL externa'),
            'intro'       => new external_value(PARAM_RAW, 'Descripción opcional', VALUE_DEFAULT, ''),
        ]);
    }

    public static function add_url(int $courseid, int $sectionnum, string $name, string $externalurl, string $intro = ''): array
    {
        $params = self::validate_parameters(self::add_url_parameters(), [
            'courseid' => $courseid, 'sectionnum' => $sectionnum, 'name' => $name, 'externalurl' => $externalurl, 'intro' => $intro,
        ]);

        [$course, $module] = self::prepare_module($params['courseid'], 'url', 'mod/url:addinstance');

        $info = new stdClass();
        $info->modulename = 'url';
        $info->module = $module->id;
        $info->section = $params['sectionnum'];
        $info->visible = 1;
        $info->name = $params['name'];
        $info->intro = $params['intro'];
        $info->introformat = FORMAT_HTML;
        $info->externalurl = $params['externalurl'];
        $info->display = 0;

        $created = add_moduleinfo($info, $course);

        return ['cmid' => (int) $created->coursemodule, 'instanceid' => (int) $created->instance, 'module' => 'url'];
    }

    public static function add_url_returns(): external_single_structure
    {
        return self::module_returns();
    }

    public static function create_assignment_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid'   => new external_value(PARAM_INT, 'ID del curso'),
            'sectionnum' => new external_value(PARAM_INT, 'Número de tema/sección'),
            'name'       => new external_value(PARAM_TEXT, 'Nombre de la tarea'),
            'intro'      => new external_value(PARAM_RAW, 'Instrucciones HTML de la tarea'),
            'maxgrade'   => new external_value(PARAM_INT, 'Puntaje máximo', VALUE_DEFAULT, 100),
            'duedate'    => new external_value(PARAM_INT, 'Fecha límite UNIX (0 = sin límite)', VALUE_DEFAULT, 0),
        ]);
    }

    public static function create_assignment(int $courseid, int $sectionnum, string $name, string $intro, int $maxgrade = 100, int $duedate = 0): array
    {
        $params = self::validate_parameters(self::create_assignment_parameters(), [
            'courseid' => $courseid, 'sectionnum' => $sectionnum, 'name' => $name, 'intro' => $intro, 'maxgrade' => $maxgrade, 'duedate' => $duedate,
        ]);

        [$course, $module] = self::prepare_module($params['courseid'], 'assign', 'mod/assign:addinstance');

        $info = new stdClass();
        $info->modulename = 'assign';
        $info->module = $module->id;
        $info->section = $params['sectionnum'];
        $info->visible = 1;
        $info->name = $params['name'];
        $info->intro = $params['intro'];
        $info->introformat = FORMAT_HTML;
        $info->alwaysshowdescription = 1;
        $info->submissiondrafts = 0;
        $info->requiresubmissionstatement = 0;
        $info->sendnotifications = 0;
        $info->sendlatenotifications = 0;
        $info->sendstudentnotifications = 1;
        $info->duedate = $params['duedate'];
        $info->allowsubmissionsfromdate = 0;
        $info->cutoffdate = 0;
        $info->gradingduedate = 0;
        $info->grade = max(1, $params['maxgrade']);
        $info->teamsubmission = 0;
        $info->requireallteammemberssubmit = 0;
        $info->blindmarking = 0;
        $info->markingworkflow = 0;
        $info->markingallocation = 0;
        $info->attemptreopenmethod = 'none';
        $info->maxattempts = -1;
        $info->assignsubmission_onlinetext_enabled = 1;
        $info->assignsubmission_file_enabled = 1;
        $info->assignsubmission_file_maxfiles = 5;
        $info->assignsubmission_file_maxsizebytes = 0;
        $info->assignfeedback_comments_enabled = 1;

        $created = add_moduleinfo($info, $course);

        return ['cmid' => (int) $created->coursemodule, 'instanceid' => (int) $created->instance, 'module' => 'assign'];
    }

    public static function create_assignment_returns(): external_single_structure
    {
        return self::module_returns();
    }

    /** @return array{0: stdClass, 1: stdClass} */
    private static function prepare_module(int $courseid, string $modname, string $addcap): array
    {
        global $DB;

        $course = get_course($courseid);
        $context = context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);
        require_capability($addcap, $context);

        $module = $DB->get_record('modules', ['name' => $modname, 'visible' => 1]);
        if (! $module) {
            throw new moodle_exception('modulenotfound', 'local_ia_moodle', '', $modname);
        }

        return [$course, $module];
    }

    private static function module_returns(): external_single_structure
    {
        return new external_single_structure([
            'cmid'       => new external_value(PARAM_INT, 'Course module ID creado'),
            'instanceid' => new external_value(PARAM_INT, 'ID de la instancia del módulo'),
            'module'     => new external_value(PARAM_ALPHANUMEXT, 'Tipo de módulo creado'),
        ]);
    }
}
