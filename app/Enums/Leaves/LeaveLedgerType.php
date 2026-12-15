<?php

namespace App\Enums\Leaves;

enum LeaveLedgerType: string
{
    case Opening = 'opening';
    case Allocation = 'allocation';
    case Reservation = 'reservation';
    case Consumption = 'consumption';
    case ReservationRelease = 'reservation_release';
    case Refund = 'refund';
    case Adjustment = 'adjustment';
    case CarryForward = 'carry_forward';
    case AnnualExpiry = 'annual_expiry';
    case DeficitSettlement = 'deficit_settlement';
    case Encashment = 'encashment';
    case SettlementTransfer = 'settlement_transfer';
    case Proration = 'proration';
}
