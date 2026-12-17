<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Training package monthly session plan managers
    |--------------------------------------------------------------------------
    |
    | Only these state admin / state staff emails can open and edit Training
    | package session targets (admin/training-package-month-plans). Their planned required
    | sessions feed the BST target on the Deliverables page.
    |
    */
    'training_package_month_plan_managers' => [
        'aadil.ishrat@pwc.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | MIS 3.4 — Capacity building of stakeholders (session entry)
    |--------------------------------------------------------------------------
    |
    | Only these state staff emails can submit stakeholder capacity-building
    | sessions. State admin can view the dashboard (read-only).
    |
    */
    'capacity_building_stakeholder_submitters' => [
        'aadil.ishrat@pwc.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | MIS 12.1 — Stakeholder Consultation Workshop
    |--------------------------------------------------------------------------
    */
    'stakeholder_consultation_workshop_submitters' => [
        'aadil.ishrat@pwc.com',
    ],

];
