<?php

namespace App\Services;

use App\Enums\Employee\EmploymentType;
use App\Models\SalaryBifurcation;
use App\Models\SalaryBifurcationMaster;
use Carbon\Carbon;

class SalaryCalculationService
{
    /**
     * Calculate salary bifurcation attributes based on CTC and master rules.
     *
     * @param  float  $ctc
     * @param  int  $masterId
     * @return array
     */
    public function calculateAttributes($ctc, $masterId)
    {
        // GROSS = CTC - PFE - ESIE - Bonus - Gratuity
        $fixedSalary = $ctc / 12;
        $master = SalaryBifurcationMaster::find($masterId);

        $bifurcationData = [
            'salary_bifurcation_master_id' => $masterId,
            'ctc' => $ctc,
            'fixed_salary' => $fixedSalary,
        ];

        if ($master) {
            if ($master->employment_type === EmploymentType::STIPEND) {
                $bifurcationData['tds_percentage'] = null;
                $bifurcationData['gross_salary'] = null;
                $stipendSalary = round($fixedSalary, 2);
                $stipendBasic = round($stipendSalary * 0.4, 2);
                $bifurcationData['basic_salary'] = $stipendBasic;
                $bifurcationData['pf_one_percentage'] = 0;
                $bifurcationData['pf_two_percentage'] = 0;
                $bifurcationData['pf_one'] = 0;
                $bifurcationData['pf_two'] = 0;
                $bifurcationData['statutory_fees'] = 0;
                $bifurcationData['cnps'] = 0;
                $bifurcationData['hra'] = round($stipendBasic * 0.5, 2);
                $bifurcationData['cc_allowance'] = round($stipendBasic * 0.55, 2);
                $bifurcationData['special_allowance'] = round($stipendBasic * 0.45, 2);
                $bifurcationData['esi_employee'] = 0;
                $bifurcationData['esi_employer'] = 0;
                $bifurcationData['bonus'] = 0;
                $bifurcationData['gratuity'] = 0;
            } elseif ($master->employment_type === EmploymentType::PROFESSIONAL) {
                // TODO: Professional calculations: Needs to be completed.
                // TODO: PF % options formulas and calculations needs to be developed.
                $bifurcationData['tds_percentage'] = $master->tds_percentage;
                $bifurcationData['gross_salary'] = 0;
                $bifurcationData['basic_salary'] = 0;
                $bifurcationData['pf_one_percentage'] = null;
                $bifurcationData['pf_two_percentage'] = null;
                $bifurcationData['pf_one'] = 0;
                $bifurcationData['pf_two'] = 0;
                $bifurcationData['cnps'] = 0;
                $bifurcationData['hra'] = 0;
                $bifurcationData['special_allowance'] = 0;
                $bifurcationData['cc_allowance'] = 0;
                $bifurcationData['esi_employee'] = 0;
                $bifurcationData['esi_employer'] = 0;
                $bifurcationData['bonus'] = 0;
                $bifurcationData['gratuity'] = 0;
            } else {
                // FTE / Contract calculations
                // fixedSalary -> monthly CTC
                $bifurcationData['tds_percentage'] = null;

                $basicPct = floatval($master->basic_percentage ?? 50);
                $p = $basicPct / 100;

                $isOptOut = ($master->pf_type == SalaryBifurcationMaster::PF_TYPE_OPT_OUT);
                $cnpsPct = floatval($master->cnps_percentage ?? 0);
                $cnpsPercentageValue = $cnpsPct / 100;

                if ($isOptOut) {
                    $ctc21k = (21000 / $p) + 2476.9325 + (21000 * $cnpsPercentageValue);

                    if ($fixedSalary > $ctc21k) {
                        $gross = $fixedSalary / (1 + $p * (0.05 + $cnpsPercentageValue));
                    } else {
                        $gross = ($fixedSalary - 744.43) / (1 + $p * (0.0825 + $cnpsPercentageValue));
                    }
                } elseif ($master->pf_type == SalaryBifurcationMaster::PF_TYPE_PERCENTAGE) {
                    $pfPct = floatval($master->pf_percentage ?? 0) / 100;
                    $pfEmp21k = max(1800, 21000 * $pfPct);
                    $pfEmployer21k = $pfEmp21k + 75 + (21000 * 0.005);
                    $ctc21k = (21000 / $p) + $pfEmployer21k + 721 + (21721 * 0.0325) + (21000 * 0.05) + (21000 * $cnpsPercentageValue);

                    if ($fixedSalary > $ctc21k) {
                        if ($pfPct > 0) {
                            $grossTry = ($fixedSalary - 75) / (1 + $p * ($pfPct + 0.055 + $cnpsPercentageValue));
                            if ($grossTry * $p * $pfPct >= 1800) {
                                $gross = $grossTry;
                            } else {
                                $gross = ($fixedSalary - 1875) / (1 + $p * (0.055 + $cnpsPercentageValue));
                            }
                        } else {
                            $gross = ($fixedSalary - 1875) / (1 + $p * (0.055 + $cnpsPercentageValue));
                        }
                    } else {
                        if ($pfPct > 0) {
                            $grossTry = ($fixedSalary - 819.4325) / (1 + $p * ($pfPct + 0.0875 + $cnpsPercentageValue));
                            if ($grossTry * $p * $pfPct >= 1800) {
                                $gross = $grossTry;
                            } else {
                                $gross = ($fixedSalary - 2619.4325) / (1 + $p * (0.0875 + $cnpsPercentageValue));
                            }
                        } else {
                            $gross = ($fixedSalary - 2619.4325) / (1 + $p * (0.0875 + $cnpsPercentageValue));
                        }
                    }
                } else {
                    $ctc21k = (21000 / $p) + (21000 * 0.13) + 721 + (21721 * 0.0325) + (21000 * 0.05) + (21000 * $cnpsPercentageValue);
                    $ctc25k = (25000 / $p) + 3250 + (25000 * 0.05) + (25000 * $cnpsPercentageValue);

                    if ($fixedSalary > $ctc25k) {
                        $gross = ($fixedSalary - 3250) / (1 + $p * (0.05 + $cnpsPercentageValue));
                    } elseif ($fixedSalary > $ctc21k) {
                        $gross = $fixedSalary / (1 + $p * (0.18 + $cnpsPercentageValue));
                    } else {
                        $gross = ($fixedSalary - 744.4325) / (1 + $p * (0.2125 + $cnpsPercentageValue));
                    }
                }

                $grossRound2 = round($gross, 2);
                $grossRounded = floor($grossRound2);

                $basic = floor($grossRounded * $p);

                $cnps = floor($basic * (floatval($master->cnps_percentage ?? 0) / 100));
                $bonus = ! $master->is_esic_not_applicable && $basic <= 21000 ? 721 : 0;
                $gratuity = ceil($basic * 0.05);

                $pfEmployee = 0;
                $pfEmployer = 0;
                $statutoryFees = 0;
                if ($isOptOut) {
                    $pfEmployee = 0;
                    $pfEmployer = 0;
                    $pfEmployerOriginal = 0;
                    $statutoryFees = 0;
                } elseif ($master->pf_type == SalaryBifurcationMaster::PF_TYPE_PERCENTAGE) {
                    $rawPf = ($basic * floatval($master->pf_percentage ?? 0)) / 100;
                    $pfEmployee = max(1800, round($rawPf));
                    $pfEmployerOriginal = round($pfEmployee + 75 + ($basic * 0.005));
                    $statutoryFees = $pfEmployerOriginal - $pfEmployee;
                    $pfEmployer = $pfEmployee;
                } else {
                    $pfEmployee = min(3000, round($basic * 0.12));
                    $pfEmployerOriginal = min(3250, round($basic * 0.13));
                    $statutoryFees = $pfEmployerOriginal - $pfEmployee;
                    $pfEmployer = $pfEmployee;
                }

                $esiEmployer = $basic <= 21000 ? round(($basic + $bonus) * 0.0325) : 0;
                $esiEmployee = $basic <= 21000 ? round(($basic + $bonus) * 0.0075) : 0;

                if ($master->is_esic_not_applicable) {
                    $esiEmployer = 0;
                    $esiEmployee = 0;
                }

                $rest = max(0, $grossRounded - $basic);
                $formulaHra = ($grossRounded > 30000) ? max(0, round($grossRounded * 0.25)) : max(0, round($grossRounded * 0.35));
                $formulaCc = ($grossRounded > 30000) ? 1600 : max(0, round($grossRounded - $basic - $formulaHra));

                $cc = 0;
                $hra = 0;
                $sa = 0;

                if ($formulaCc > $rest) {
                    $cc = $rest;
                    $rest = 0;
                } else {
                    $cc = $formulaCc;
                    $rest = $rest - $formulaCc;
                }

                if ($rest > 0) {
                    if ($formulaHra > $rest) {
                        $hra = $rest;
                        $rest = 0;
                    } else {
                        $hra = $formulaHra;
                        $rest = $rest - $formulaHra;
                    }
                }

                if ($rest > 0) {
                    $sa = $rest;
                }

                // Update grossRounded to reflect negative SA adjustment
                $grossRounded = $basic + $hra + $cc + $sa;

                // 1. Difference Absorption Logic:
                $calculatedCtc = $grossRounded + $pfEmployer + $statutoryFees + $esiEmployer + $gratuity + $cnps + $bonus;
                $diff = $fixedSalary - $calculatedCtc;
                if ($diff != 0) {
                    if ($sa > 0) {
                        $sa = $sa + $diff;
                    } elseif ($hra > 0) {
                        $hra = $hra + $diff;
                    } else {
                        $cc = $cc + $diff;
                    }
                    // Update grossRounded again
                    $grossRounded = $basic + $hra + $cc + $sa;
                }

                $bifurcationData['gross_salary'] = $grossRounded;
                $bifurcationData['basic_salary'] = $basic;
                $bifurcationData['hra'] = $hra;
                $bifurcationData['cc_allowance'] = $cc;
                $bifurcationData['special_allowance'] = $sa;

                $bifurcationData['cnps'] = $cnps;
                $bifurcationData['bonus'] = $bonus;
                $bifurcationData['esi_employer'] = $esiEmployer;
                $bifurcationData['gratuity'] = $gratuity;

                if ($isOptOut) {
                    $bifurcationData['pf_one_percentage'] = 0;
                    $bifurcationData['pf_one'] = 0;
                    $bifurcationData['pf_two_percentage'] = 0;
                    $bifurcationData['pf_two'] = 0;
                    $bifurcationData['statutory_fees'] = 0;
                } else {
                    // PF Employee (PF1 / PF-S)
                    $pfOnePercentage = $basic > 0 ? round(($pfEmployee / $basic) * 100, 2) : 0;
                    $bifurcationData['pf_one_percentage'] = $pfOnePercentage;
                    $bifurcationData['pf_one'] = $pfEmployee;

                    // PF Employer (PF2 / PF-E)
                    $pfTwoPercentage = $basic > 0 ? round(($pfEmployer / $basic) * 100, 2) : 0;
                    $bifurcationData['pf_two_percentage'] = $pfTwoPercentage;
                    $bifurcationData['pf_two'] = $pfEmployer;
                    $bifurcationData['statutory_fees'] = $statutoryFees;
                }
                $bifurcationData['esi_employee'] = $esiEmployee;
            }
        } else {
            // Fallback default calculation (compatibility)
            $bifurcationData['tds_percentage'] = null;

            $basicPct = 50;
            $p = $basicPct / 100;

            // Step 2 — Calculate CTC Boundaries
            $ctc21k = (21000 / $p) + (21000 * 0.13) + 721 + (21721 * 0.0325) + (21000 * 0.05);
            $ctc25k = (25000 / $p) + 3250 + (25000 * 0.05);

            // Step 3 — Select Formula and Calculate Gross
            if ($fixedSalary > $ctc25k) {
                $gross = ($fixedSalary - 3250) / (1 + $p * 0.05);
            } elseif ($fixedSalary > $ctc21k) {
                $gross = $fixedSalary / (1 + $p * 0.18);
            } else {
                $gross = ($fixedSalary - 744.4325) / (1 + $p * 0.2125);
            }

            $grossRound2 = round($gross, 2);
            $grossRounded = floor($grossRound2);

            $basic = floor($grossRounded * $p);

            $cnps = 0;
            $bonus = $basic <= 21000 ? 721 : 0;
            $gratuity = ceil($basic * 0.05);

            // PF Employee (PF1 / PF-S)
            $pfEmployee = min(3000, round($basic * 0.12));
            $pfEmployerOriginal = min(3250, round($basic * 0.13));
            $statutoryFees = $pfEmployerOriginal - $pfEmployee;
            $pfEmployer = $pfEmployee;
            $esiEmployer = $basic <= 21000 ? round(($basic + $bonus) * 0.0325) : 0;

            $rest = max(0, $grossRounded - $basic);
            $formulaHra = ($grossRounded > 30000) ? max(0, round($grossRounded * 0.25)) : max(0, round($grossRounded * 0.35));
            $formulaCc = ($grossRounded > 30000) ? 1600 : max(0, round($grossRounded - $basic - $formulaHra));

            $cc = 0;
            $hra = 0;
            $sa = 0;

            if ($formulaCc > $rest) {
                $cc = $rest;
                $rest = 0;
            } else {
                $cc = $formulaCc;
                $rest = $rest - $formulaCc;
            }

            if ($rest > 0) {
                if ($formulaHra > $rest) {
                    $hra = $rest;
                    $rest = 0;
                } else {
                    $hra = $formulaHra;
                    $rest = $rest - $formulaHra;
                }
            }

            if ($rest > 0) {
                $sa = $rest;
            }

            $grossRounded = $basic + $hra + $cc + $sa;

            // 1. Difference Absorption Logic:
            $calculatedCtc = $grossRounded + $pfEmployer + $statutoryFees + $esiEmployer + $gratuity + $cnps + $bonus;
            $diff = $fixedSalary - $calculatedCtc;
            if ($diff != 0) {
                if ($sa > 0) {
                    $sa = $sa + $diff;
                } elseif ($hra > 0) {
                    $hra = $hra + $diff;
                } else {
                    $cc = $cc + $diff;
                }
                // Update grossRounded again
                $grossRounded = $basic + $hra + $cc + $sa;
            }

            $bifurcationData['gross_salary'] = $grossRounded;
            $bifurcationData['basic_salary'] = $basic;
            $bifurcationData['hra'] = $hra;
            $bifurcationData['cc_allowance'] = $cc;
            $bifurcationData['special_allowance'] = $sa;

            $bifurcationData['cnps'] = $cnps;
            $bifurcationData['bonus'] = $bonus;
            $bifurcationData['esi_employer'] = $esiEmployer;
            $bifurcationData['gratuity'] = $gratuity;

            // PF Employee (PF1 / PF-S)
            $pfOnePercentage = $basic > 0 ? round(($pfEmployee / $basic) * 100, 2) : 0;
            $bifurcationData['pf_one_percentage'] = $pfOnePercentage;
            $bifurcationData['pf_one'] = $pfEmployee;

            // PF Employer (PF2 / PF-E)
            $pfTwoPercentage = $basic > 0 ? round(($pfEmployer / $basic) * 100, 2) : 0;
            $bifurcationData['pf_two_percentage'] = $pfTwoPercentage;
            $bifurcationData['pf_two'] = $pfEmployer;
            $bifurcationData['statutory_fees'] = $statutoryFees;

            // ESI Employee
            $esiEmployee = $basic <= 21000 ? round(($basic + $bonus) * 0.0075) : 0;
            $bifurcationData['esi_employee'] = $esiEmployee;
        }

        return $bifurcationData;
    }

    /**
     * Prorates provident fund contributions for the payable portion of the salary cycle.
     */
    public function calculateProratedPf(SalaryBifurcation $salaryBifurcation, $lwpDays, $totalDays)
    {
        $totalDays = max(0, floatval($totalDays));
        $lwpDays = max(0, min($totalDays, floatval($lwpDays)));
        $basicSalary = floatval($salaryBifurcation->basic_salary ?? 0);
        $proratedBasic = $totalDays > 0 ? $basicSalary * (($totalDays - $lwpDays) / $totalDays) : 0;
        $master = $salaryBifurcation->master;
        $pfType = $master->pf_type ?? SalaryBifurcationMaster::PF_TYPE_DEFAULT;

        if ($master?->employment_type === EmploymentType::STIPEND || $pfType == SalaryBifurcationMaster::PF_TYPE_OPT_OUT) {
            $pfEmployee = 0;
            $pfEmployerOriginal = 0;
        } elseif ($pfType == SalaryBifurcationMaster::PF_TYPE_PERCENTAGE) {
            $pfEmployee = max(1800, round($proratedBasic * floatval($master->pf_percentage ?? 0) / 100));
            $pfEmployerOriginal = round($pfEmployee + 75 + ($proratedBasic * 0.005));
        } else {
            $pfEmployee = min(3000, round($proratedBasic * 0.12));
            $pfEmployerOriginal = min(3250, round($proratedBasic * 0.13));
        }

        return [
            'pf_one' => $pfEmployee,
            'pf_two' => $pfEmployee,
            'statutory_fees' => $pfEmployerOriginal - $pfEmployee,
        ];
    }

    /**
     * Calculate attributes and create a new SalaryBifurcation record.
     *
     * @param  int  $employeeId
     * @param  float  $ctc
     * @param  int  $masterId
     * @param  string  $effectiveDate
     * @return SalaryBifurcation
     */
    public function calculateAndCreate($employeeId, $ctc, $masterId, $effectiveDate)
    {
        $bifurcationData = $this->calculateAttributes($ctc, $masterId);
        $bifurcationData['employee_id'] = $employeeId;
        $bifurcationData['valid_from'] = $effectiveDate;
        $bifurcationData['valid_to'] = null;

        // Close old bifurcation valid_to if exists
        $oldSalaryBifurcation = SalaryBifurcation::where('employee_id', $employeeId)->whereNull('valid_to')->latest()->first();
        if ($oldSalaryBifurcation) {
            $oldSalaryBifurcation->valid_to = Carbon::parse($effectiveDate)->subDay();
            $oldSalaryBifurcation->update();
        }

        $bifurcation = new SalaryBifurcation;
        $bifurcation->fill($bifurcationData);
        $bifurcation->save();

        return $bifurcation;
    }
}
