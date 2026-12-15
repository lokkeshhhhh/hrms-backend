<?php

use App\Enums\InterviewType;
use App\Enums\Leaves\PolicyLeaveType;
use App\Jobs\SendBirthdayWishEmail;
use App\Jobs\SendWorkAnniversaryEmail;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Milestone;
use App\Models\ProjectEmployee;
use App\Models\ProjectManager;
use App\Models\Setting;
use App\Models\Task;
use App\Support\PrivateMedia;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

if (! function_exists('sendResponse')) {
    /**
     * Sends legacy module responses as JSON with a valid HTTP status.
     */
    function sendResponse($data, $message, $code)
    {
        $status = (int) $code;
        if ($status < 200 || $status > 599) {
            report(new RuntimeException('The operation returned an invalid HTTP status.'));
            $status = 500;
            $message = 'The operation could not be completed.';
        }

        $response = [
            'code' => $status,
            'message' => $message,
            'data' => $data,
        ];

        return response()->json($response, $status);
    }
}

if (! function_exists('updateTaskStatus')) {
    /**
     * Moves a project task to the configured In Progress status.
     */
    function updateTaskStatus($id)
    {
        $task = Task::where('id', $id)->first();
        $task->status = config('variable.task_in_progress_status_id');
        $task->update();

        return true;
    }
}

if (! function_exists('updateMilestoneStatus')) {
    /**
     * Marks the associated project milestone as in progress.
     */
    function updateMilestoneStatus($id)
    {
        $milestone = Milestone::where('id', $id)->first();
        $milestone->status = 2;
        $milestone->update();

        return true;
    }
}

if (! function_exists('fetchProjectEmployeeString')) {
    /**
     * Builds the employee name list used in project displays and reports.
     */
    function fetchProjectEmployeeString($id)
    {
        $projectEmployees = ProjectEmployee::where('project_id', $id)->with('employee')->get();
        $employeesName = $projectEmployees->pluck('employee.User.name')->toArray();

        return implode(', ', $employeesName);
    }
}
if (! function_exists('fetchProjectManagerString')) {
    /**
     * Builds the primary project manager name list used in project displays and reports.
     */
    function fetchProjectManagerString($id)
    {
        $projectManagers = ProjectManager::where('project_id', $id)->where('is_sub_manager', '0')->with('User')->get();
        $managersName = $projectManagers->pluck('User.name')->toArray();

        return implode(', ', $managersName);
    }
}
if (! function_exists('fetchProjectSubManagersString')) {
    /**
     * Builds the project sub-manager name list used in project displays and reports.
     */
    function fetchProjectSubManagersString($id)
    {
        $projectSubManagers = ProjectManager::where('project_id', $id)->where('is_sub_manager', '1')->with('User')->get();
        $subManagersName = $projectSubManagers->pluck('User.name')->toArray();

        return implode(', ', $subManagersName);
    }
}

if (! function_exists('sendBirthdayWishEmail')) {
    /**
     * Queues the configured birthday message for the employee.
     */
    function sendBirthdayWishEmail($employee)
    {
        $setting = Setting::where('id', config('variable.template_birthday_wish'))->first();
        if ($setting) {
            $text = $setting->value;
            $text = Str::replace('__NAME__', $employee->fullName, $text);
            $details = [
                'text' => $text,
                'employee' => $employee,
            ];

            // send all mail in the queue.
            $job = (new SendBirthdayWishEmail($details))
                ->delay(
                    now()
                        ->addSeconds(5)
                );
            dispatch($job);

            return true;
        }
    }
}

if (! function_exists('sendWorkAnniversaryEmail')) {
    /**
     * Queues the configured work anniversary message for the employee.
     */
    function sendWorkAnniversaryEmail($employee)
    {
        $setting = Setting::where('id', config('variable.template_work_anniversary'))->first();
        if ($setting) {
            $toDate = Carbon::now();
            $fromDate = Carbon::parse($employee->joining_date);
            $duration = $toDate->diffInYears($fromDate, true);
            $text = $setting->value;
            $text = Str::replace('__NAME__', $employee->fullName, $text);
            $text = Str::replace('__DURATION__', $duration, $text);
            $details = [
                'text' => $text,
                'employee' => $employee,
            ];

            // send all mail in the queue.
            $job = (new SendWorkAnniversaryEmail($details))
                ->delay(
                    now()
                        ->addSeconds(5)
                );
            dispatch($job);

            return true;
        }
    }
}

if (! function_exists('storeMedia')) {
    /**
     * Stores an optional attachment through private managed storage and returns its legacy filename.
     */
    function storeMedia($incomingFile, string $incomingFileName, string $saveLocation): ?string
    {
        return $incomingFile ? PrivateMedia::store($incomingFile, $incomingFileName, $saveLocation) : null;
    }
}

if (! function_exists('employeeEwdExists')) {

    /**
     * Checks whether the employee has a sanctioned extra working day for the selected date.
     */
    function employeeEwdExists()
    {
        $existingSanctionedEwd = false;

        /** @var Employee|null */
        $employee = Employee::where('user_id', auth()->user()->id)->first();
        if (! is_null($employee)) {
            $existingSanctionedEwd = Leave::of($employee->id)
                ->ofType(PolicyLeaveType::ExtraWorkingDay->id())
                ->sanctioned()
                ->where(function (Builder $query) {
                    $query->whereDate('date', Carbon::now())->whereNotIn('status', [0, 3]);
                })
                ->exists();
        }

        return $existingSanctionedEwd;
    }
}

if (! function_exists('floatsAreEqual')) {
    /**
     * Instead of checking if two floating-point numbers are exactly equal, check if they are close enough by using a small tolerance (epsilon).
     */
    function floatsAreEqual(float $num1, float $num2, float $epsilon = 0.00001)
    {
        return abs($num1 - $num2) < $epsilon;
    }
}
if (! function_exists('unauthorizedAccessError')) {
    /**
     * Returns the legacy unauthorized response expected by the requesting client.
     */
    function unauthorizedAccessError($isAjaxRequest = false)
    {
        if ($isAjaxRequest) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        return response()->json(['message' => 'Unauthorized action.'], 403);
    }
}

if (! function_exists('recordNotFoundError')) {
    /**
     * Returns the legacy missing-record response expected by the requesting client.
     */
    function recordNotFoundError($isAjaxRequest = false)
    {
        $message = 'Record not found, please check.';
        if ($isAjaxRequest) {
            return response()->json(['message' => $message], 404);
        }

        return response()->json(['message' => $message], 404);
    }
}

if (! function_exists('generatePassword')) {
    /**
     * Generate a random password with a specified length.
     *
     * The password will include at least one symbol, one lowercase letter,
     * one uppercase letter, and one number. It will be randomly shuffled
     * to ensure a strong password. If the requested length is less than 8,
     * it will automatically default to 8.
     *
     * @param  int  $requestedLength  The desired length of the password. Default is 8.
     *                                Minimum length allowed is 8 characters.
     * @return string The generated password.
     */
    function generatePassword($requestedLength = 8)
    {
        if ($requestedLength < 8) {
            $requestedLength = 8;
        }

        $symbols = ",'.?:!#&()*-/;{}@[]_";
        $lowerCase = 'abcdefghijklmnopqrstuvwxyz';
        $upperCase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $allowedCharacters = ",'.?:!#&()*-/;{}@[]_aAbBcCdDeEfFgGhHiIjJkKlLmMnNoOpPqQrRsStTuUvVwWxXyYzZ0123456789";

        $password = '';
        $password .= $symbols[random_int(0, strlen($symbols) - 1)];
        $password .= $lowerCase[random_int(0, strlen($lowerCase) - 1)];
        $password .= $upperCase[random_int(0, strlen($upperCase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];

        $passwordLength = 4;
        $allowedCharactersLength = strlen($allowedCharacters);
        while ($passwordLength != $requestedLength) {
            $characterToBeAdded = $allowedCharacters[random_int(0, $allowedCharactersLength - 1)];
            if (! str_contains($password, $characterToBeAdded)) {
                $password .= $characterToBeAdded;
                $passwordLength += 1;
            }
        }

        return str_shuffle($password);
    }
}

if (! function_exists('interviewTypes')) {
    /**
     * Provides interview type values and labels for recruitment forms.
     */
    function interviewTypes()
    {
        $interviewTypeCases = InterviewType::cases();

        return array_combine(
            array_map(fn ($type) => $type->value, $interviewTypeCases),
            array_map(fn ($type) => $type->displayText(), $interviewTypeCases),
        );
    }
}

if (! function_exists('throwableStatusCode')) {
    /**
     * Preserves the status of an HTTP exception and uses 500 for unexpected errors.
     */
    function throwableStatusCode(Throwable $th)
    {
        return $th instanceof HttpException ? $th->getStatusCode() : 500;
    }
}
