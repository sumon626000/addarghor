<?php

namespace App\Enums;

enum StaffPermission: string
{
    case AccessPanel = 'panel.access';
    case ModerateMessages = 'moderation.manage';
    case ManageMembers = 'members.manage';
    case ManageGroups = 'groups.manage';
    case ManageContent = 'content.manage';
    case ManageAdda = 'adda.manage';
    case ViewPayments = 'payments.view';
    case ManagePayments = 'payments.manage';
    case RefundPayments = 'payments.refund';
    case ManageSettings = 'settings.manage';
    case ManageStaff = 'staff.manage';
    case ExportData = 'data.export';
    case ViewActionLog = 'audit_logs.view';
}
