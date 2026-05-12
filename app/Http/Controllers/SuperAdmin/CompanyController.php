<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CompanyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $companies = Company::orderBy('created_at', 'desc')->paginate(15);

        return view('super-admin.companies.index', compact('companies'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('super-admin.companies.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCompanyRequest $request)
    {
        try {
            Company::create([
                'company_name' => $request->company_name,
            ]);

            return redirect()->route('super-admin.companies.index')
                           ->with('success', 'Company created successfully.');
        } catch (\Exception $e) {
            Log::error('Error creating company: ' . $e->getMessage());
            return redirect()->back()
                           ->withInput()
                           ->with('error', 'Failed to create company. Please try again.');
        }
    }

    /**
     * Display the specified resource.
     */


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Company $company)
    {
        return view('super-admin.companies.edit', compact('company'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCompanyRequest $request, Company $company)
    {
        try {
            $company->update([
                'company_name' => $request->company_name,
            ]);

            return redirect()->route('super-admin.companies.index')
                           ->with('success', 'Company updated successfully.');
        } catch (\Exception $e) {
            Log::error('Error updating company: ' . $e->getMessage());
            return redirect()->back()
                           ->withInput()
                           ->with('error', 'Failed to update company. Please try again.');
        }
    }

    /**
     * Soft delete the specified resource.
     */
    public function destroy(Company $company)
    {
        try {
            $company->delete();

            return redirect()->route('super-admin.companies.index')
                           ->with('success', 'Company deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Error deleting company: ' . $e->getMessage());
            return redirect()->back()
                           ->with('error', 'Failed to delete company. Please try again.');
        }
    }

    /**
     * Restore a soft-deleted company.
     */
    public function restore($id)
    {
        try {
            $company = Company::onlyTrashed()->findOrFail($id);
            $company->restore();

            return redirect()->route('super-admin.companies.index')
                           ->with('success', 'Company restored successfully.');
        } catch (\Exception $e) {
            Log::error('Error restoring company: ' . $e->getMessage());
            return redirect()->back()
                           ->with('error', 'Failed to restore company. Please try again.');
        }
    }

    /**
     * Permanently delete a soft-deleted company.
     */
    public function forceDelete($id)
    {
        try {
            $company = Company::onlyTrashed()->findOrFail($id);
            $company->forceDelete();

            return redirect()->route('super-admin.companies.index', ['show_deleted' => true])
                           ->with('success', 'Company permanently deleted.');
        } catch (\Exception $e) {
            Log::error('Error permanently deleting company: ' . $e->getMessage());
            return redirect()->back()
                           ->with('error', 'Failed to permanently delete company. Please try again.');
        }
    }
}
