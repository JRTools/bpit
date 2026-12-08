<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetLearningExercise;
use App\Mcp\Tools\ListCurricula;
use App\Mcp\Tools\ListLearningExercises;
use App\Mcp\Tools\ManageCurriculum;
use App\Mcp\Tools\ManageSitePage;
use App\Mcp\Tools\ManageStudyPath;
use App\Mcp\Tools\ReadCurriculum;
use App\Mcp\Tools\SaveLearningExercise;
use App\Mcp\Tools\SetExercisePublication;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('BPIT Lerninhalte')]
#[Version('1.1.0')]
#[Instructions('Verwaltet BPIT-Lehrpläne, Lernziele, Zuordnungen, Lerneinheiten, eigenständige Lernpfade und Webseiten. Neue Einheiten sind Entwürfe. Veröffentliche sie separat nach der Prüfung. Verwende für Änderungen, die bestehende Antworten fachlich entwerten würden, eine neue ID.')]
class LearningContentServer extends Server
{
    protected array $tools = [
        ListLearningExercises::class,
        GetLearningExercise::class,
        SaveLearningExercise::class,
        SetExercisePublication::class,
        ListCurricula::class,
        ReadCurriculum::class,
        ManageCurriculum::class,
        ManageStudyPath::class,
        ManageSitePage::class,
    ];
}
