<?php

declare(strict_types=1);

namespace App\Shared\Audit;

/**
 * Actions sensibles consignees dans le journal d'audit.
 */
enum AuditAction: string
{
    case AccessLinkCreated = 'access_link.created';
    case AccessLinkRevoked = 'access_link.revoked';
    case AccountCreated = 'account.created';
    case AccommodationDeleted = 'accommodation.deleted';
    case AccountDeleted = 'account.deleted';
    case AccountDisabled = 'account.disabled';
    case AccountEnabled = 'account.enabled';
    case AccountsClosed = 'accounts.closed';
    case AccountsReopened = 'accounts.reopened';
    case ActivityDeleted = 'activity.deleted';
    case AdminGranted = 'admin.granted';
    case AdminRevoked = 'admin.revoked';
    case ContactDeleted = 'contact.deleted';
    case ContributionsUpdated = 'contributions.updated';
    case DataExported = 'data.exported';
    case EventCreated = 'event.created';
    case DateOptionDeleted = 'date_option.deleted';
    case EventDeleted = 'event.deleted';
    case ExpenseCreated = 'expense.created';
    case ExpenseDeleted = 'expense.deleted';
    case ExpenseUpdated = 'expense.updated';
    case LoginSucceeded = 'auth.login_succeeded';
    case LoginFailed = 'auth.login_failed';
    case LoggedOut = 'auth.logged_out';
    case MemberInvited = 'member.invited';
    case MemberJoined = 'member.joined';
    case MemberRemoved = 'member.removed';
    case MemberUpdated = 'member.updated';
    case JoinLinkCreated = 'join_link.created';
    case JoinLinkRevoked = 'join_link.revoked';
    case ParticipantDeleted = 'participant.deleted';
    case PasswordChanged = 'auth.password_changed';
    case PhotoDeleted = 'photo.deleted';
    case PollDeleted = 'poll.deleted';
    case ScheduleItemDeleted = 'schedule_item.deleted';
    case TaskDeleted = 'task.deleted';
    case TransferCreated = 'transfer.created';
    case TransferDeleted = 'transfer.deleted';
    case TripDeleted = 'trip.deleted';
}
