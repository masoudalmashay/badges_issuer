<?php

namespace App\Services\DataEntryPoint;

use App\Models\Badge;
use App\Models\Company;
use App\Models\CompanyTransfer;
use App\Models\Employee;
use App\Models\Request;
use App\Models\User;

class DataEntryFetcherService
{
    protected $user;

    protected ?int $entryPointId;

    protected bool $isAdmin;

    public function __construct($user)
    {
        $this->user = $user;
        $this->isAdmin = $user->isAdmin();
        $this->entryPointId = $user->data_entry_point_id;
    }

    public function getCompanies()
    {
        $query = Company::query();

        if (! $this->isAdmin) {
            $query->where('data_entry_point_id', $this->entryPointId)
                ->where('created_by', $this->user->id);
        }

        return $query->get();
    }

    public function getEmployees($companies = null)
    {
        $companies ??= $this->getCompanies();

        return Employee::whereIn('company_id', $companies->pluck('id'))->get();
    }

    public function getBadges($employees = null)
    {
        $employees ??= $this->getEmployees();
        $query = Badge::query();

        if (! $this->isAdmin) {
            $query->where('data_entry_point_id', $this->entryPointId)
                ->whereIn('employee_id', $employees->pluck('id'));
        }

        return $query->get();
    }

    public function getRequests()
    {
        $query = Request::query();

        if (! $this->isAdmin) {
            $userIds = User::where('data_entry_point_id', $this->entryPointId)->pluck('id');
            $query->whereIn('submitted_by', $userIds);
        }

        return $query->get();
    }

    public function getTransfers()
    {
        $query = CompanyTransfer::query();

        if (! $this->isAdmin) {
            $query->where(function ($q) {
                $q->where('from_point_id', $this->entryPointId)
                    ->orWhere('to_point_id', $this->entryPointId);
            });
        }

        return $query->get();
    }

    public function all()
    {
        $companies = $this->getCompanies();
        $employees = $this->getEmployees($companies);
        $badges = $this->getBadges($employees);
        $requests = $this->getRequests();
        $transfers = $this->getTransfers();

        return compact('companies', 'employees', 'badges', 'requests', 'transfers');
    }
}
