<?php

namespace App\Enums;

enum EducationLevel: string
{
    case None = 'none';
    case IntermediateDiploma = 'intermediate_diploma';
    case HighDiploma = 'high_diploma';
    case Bachelor = 'bachelor';
    case Master = 'master';
    case Phd = 'phd';
    case HigherEducation = 'higher_education';
}
