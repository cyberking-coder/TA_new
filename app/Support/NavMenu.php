<?php

namespace App\Support;

use App\Models\AppSetting;

class NavMenu
{
    // Every navbar link and sublink that can carry a NEW badge, grouped as in the menu.
    public const ITEMS = [
        'Top-level menu' => [
            'top-about'    => 'About TA',
            'join-as-jawan' => 'TA GD / JCO Entry',
            'top-officer'  => 'Join As An Officer',
            'top-sms'      => 'SMS Alerts',
            'top-whatsnew' => "What's New",
            'top-study'    => 'Study Material',
        ],
        'About TA' => [
            'history-and-introduction' => 'History & Introduction',
            'ecological-ta'            => 'Ecological TA',
            'departmental-ta'          => 'Departmental TA',
            'what-army-offers-you'     => 'What The Army Offers You',
            'service-benefits'         => 'Service Benefits',
            'rules-and-regulations'    => 'Rules & Regulations',
            'ta-policies'              => 'TA Policies',
            'ta-command-contacts'      => 'TA Command Contacts',
        ],
        'Join As An Officer' => [
            'officer-civilian-candidates'      => 'Civilian Candidates',
            'officer-syllabus'                 => 'Syllabus & Exam Pattern',
            'prev-papers'                      => 'Previous Solved Papers',
            'practice-papers'                  => 'Practice Papers',
            'sub-study'                        => 'Study Material',
            'medical-examination'              => 'Medical Examination',
            'officer-training'                 => 'Training',
            'ssb-selection-center-information' => 'SSB Centres',
            'ssb-interview-instructions'       => 'SSB Interview Instructions',
            'ssb-5-days-video'                 => 'SSB Videos',
            'officer-ex-service'               => 'Ex-Service Officers',
        ],
        'SMS Alerts' => [
            'sms-gd'      => 'For GD / JCO',
            'sms-officer' => 'For Officer Entry',
            'sms-result'  => 'Result Notification Registration',
        ],
    ];

    public static function newKeys(): array
    {
        $keys = json_decode((string) AppSetting::get('nav_new_keys', '[]'), true);

        return is_array($keys) ? $keys : [];
    }
}
