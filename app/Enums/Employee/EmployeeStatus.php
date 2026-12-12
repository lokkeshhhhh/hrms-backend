<?php

namespace App\Enums\Employee;

use Illuminate\Support\Str;

enum EmployeeStatus: int
{
    case Inactive = 0;
    case Active = 1;
    case Onboarding = 2;
    case Suspended = 3;
    case Hidden = 4;
    case Probation = 5;
    case Resigned = 6;
    case Terminated = 7;
    case ResignedDeboarded = 8;
    case TerminatedDeboarded = 9;
    case ResignedSettled = 10;
    case TerminatedSettled = 11;
    case ResignedSuspended = 12;
    case TerminatedSuspended = 13;

    public static function working(): array
    {
        return [self::Active, self::Probation, self::Resigned, self::Terminated];
    }

    public static function archived(): array
    {
        return [self::Inactive, self::Hidden, self::ResignedSettled, self::TerminatedSettled];
    }

    public static function separating(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status->exitType() !== null));
    }

    public function directoryGroup(): string
    {
        return match (true) {
            in_array($this, self::archived(), true) => 'archived',
            $this === self::Onboarding => 'onboarding',
            $this->exitType() !== null => 'exiting',
            default => 'active',
        };
    }

    public function label(): string
    {
        return Str::headline($this->name);
    }

    public function exitType(): ?ExitType
    {
        return match ($this) {
            self::Resigned, self::ResignedDeboarded, self::ResignedSettled, self::ResignedSuspended => ExitType::Resignation,
            self::Terminated, self::TerminatedDeboarded, self::TerminatedSettled, self::TerminatedSuspended => ExitType::Termination,
            default => null,
        };
    }

    public function exitStatus(): ExitStatus
    {
        return match ($this) {
            self::ResignedDeboarded, self::TerminatedDeboarded => ExitStatus::Deboarded,
            self::ResignedSettled, self::TerminatedSettled => ExitStatus::Settled,
            default => ExitStatus::Pending,
        };
    }

    public function isSuspended(): bool
    {
        return in_array($this, [
            self::Suspended, self::ResignedSuspended, self::TerminatedSuspended,
            self::ResignedDeboarded, self::TerminatedDeboarded, self::ResignedSettled, self::TerminatedSettled,
        ], true);
    }

    public static function exiting(ExitType $type, ExitStatus $stage = ExitStatus::Pending, bool $suspended = false): self
    {
        $resigned = $type === ExitType::Resignation;

        return match ($stage) {
            ExitStatus::Pending => $suspended
                ? ($resigned ? self::ResignedSuspended : self::TerminatedSuspended)
                : ($resigned ? self::Resigned : self::Terminated),
            ExitStatus::Deboarded => $resigned ? self::ResignedDeboarded : self::TerminatedDeboarded,
            ExitStatus::Settled => $resigned ? self::ResignedSettled : self::TerminatedSettled,
        };
    }
}
