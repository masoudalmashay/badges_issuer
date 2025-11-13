<?php

// app/Enums/PermissionEnum.php

namespace App\Enums;

enum PermissionEnum: string
{
    // User management
    case VIEW_USERS = 'view_users';
    case CREATE_USERS = 'create_users';
    case EDIT_USERS = 'edit_users';
    case DELETE_USERS = 'delete_users';

    // Data entry
    case CREATE_REQUEST = 'create_request';
    case EDIT_DIRECTLY = 'edit_directly';
    case APPROVE_REQUEST = 'approve_request';
    case REJECT_REQUEST = 'reject_request';

    // System / Admin
    case VIEW_REPORTS = 'view_reports';
    case MANAGE_SETTINGS = 'manage_settings';
}
