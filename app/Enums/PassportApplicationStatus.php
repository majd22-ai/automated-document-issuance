<?php

namespace App\Enums;

enum PassportApplicationStatus: string
{
    case Draft = 'Draft';
    case Submitted = 'Submitted';
    case UnderReview = 'Under Review';
    case NeedsCorrection = 'Needs Correction';
    case Resubmitted = 'Resubmitted';
    case Reviewed = 'Reviewed';
    case AwaitingPayment = 'Awaiting Payment';
    case Paid = 'Paid';
    case AppointmentConfirmed = 'Appointment Confirmed';
    case Issued = 'Issued';
    case Delivered = 'Delivered';
    case NoShow = 'No Show';
    case Rejected = 'Rejected';
    case Cancelled = 'Cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Submitted => 'تم تقديم الطلب',
            self::UnderReview => 'قيد المراجعة',
            self::NeedsCorrection => 'يحتاج إلى استكمال',
            self::Resubmitted => 'أعيد إرسال الطلب',
            self::Reviewed => 'اكتملت المراجعة',
            self::AwaitingPayment => 'بانتظار الدفع',
            self::Paid => 'تم الدفع',
            self::AppointmentConfirmed => 'تم تأكيد الموعد',
            self::Issued => 'تم إصدار الوثيقة التجريبية',
            self::Delivered => 'تم التسليم',
            self::NoShow => 'لم يحضر المواطن',
            self::Rejected => 'مرفوض',
            self::Cancelled => 'ملغي',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Rejected, self::Cancelled], true);
    }

    public function isOpen(): bool
    {
        return ! $this->isTerminal();
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Draft => [self::Submitted, self::Cancelled],
            self::Submitted => [self::UnderReview, self::NeedsCorrection, self::Rejected, self::Cancelled],
            self::UnderReview => [self::NeedsCorrection, self::Reviewed, self::AwaitingPayment, self::Rejected, self::Cancelled],
            self::NeedsCorrection => [self::Resubmitted, self::Cancelled],
            self::Resubmitted => [self::UnderReview, self::NeedsCorrection, self::Reviewed, self::AwaitingPayment, self::Rejected, self::Cancelled],
            self::Reviewed => [self::AwaitingPayment, self::NeedsCorrection, self::Rejected],
            self::AwaitingPayment => [self::Paid, self::AppointmentConfirmed, self::Cancelled, self::Rejected],
            self::Paid => [self::AppointmentConfirmed, self::Issued],
            self::AppointmentConfirmed => [self::Issued, self::NoShow, self::Delivered],
            self::NoShow => [self::AppointmentConfirmed, self::Cancelled],
            self::Issued => [self::Delivered],
            default => [],
        }, true);
    }

    public function toCoreStatus(): ServiceRequestStatus
    {
        return match ($this) {
            self::Draft, self::Submitted, self::Resubmitted => ServiceRequestStatus::Submitted,
            self::UnderReview => ServiceRequestStatus::UnderReview,
            self::NeedsCorrection => ServiceRequestStatus::RequiresCorrection,
            self::Reviewed, self::AwaitingPayment => ServiceRequestStatus::Accepted,
            self::Paid, self::AppointmentConfirmed, self::NoShow => ServiceRequestStatus::Approved,
            self::Issued => ServiceRequestStatus::Processing,
            self::Delivered => ServiceRequestStatus::Completed,
            self::Rejected => ServiceRequestStatus::Rejected,
            self::Cancelled => ServiceRequestStatus::Cancelled,
        };
    }
}
