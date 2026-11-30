<?php

namespace App\Modules\System;

use App\Http\Requests\AttendanceCheckOutRequest;
use App\Http\Requests\AttendanceFormRequest;
use App\Http\Requests\BulkAttendanceRequest;
use App\Http\Requests\ChildHandoverRequest;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class AttendanceController extends SystemController
{
    protected $attendance_service;

    public function __construct(AttendanceService $attendance_service)
    {
        parent::__construct();
        $this->attendance_service = $attendance_service;
    }

    /**
     * Daily attendance interactive dashboard / roster
     */
    public function daily(Request $request)
    {
        return $this->view('attendance.daily', $this->attendance_service->loadDailyViewData($request));
    }

    /**
     * Record single check-in
     */
    public function checkIn(AttendanceFormRequest $request)
    {
        $result = $this->attendance_service->checkIn($request->validated());
        if ($result['status']) {
            return $this->success($result['message'], ['data' => $result['data']]);
        }

        return $this->fail($result['message']);
    }

    /**
     * Record single check-out
     */
    public function checkOut($id, AttendanceCheckOutRequest $request)
    {
        $result = $this->attendance_service->checkOut($id, $request);
        if ($result['status']) {
            return $this->success($result['message'], ['data' => $result['data']]);
        }

        return $this->fail($result['message']);
    }

    /**
     * Mark child Absent or Excused
     */
    public function markAbsent(Request $request)
    {
        $request->validate([
            'child_id'        => 'required|exists:children,id',
            'attendance_date' => 'required|date',
            'status'          => 'required|in:absent,excused,sick',
            'remarks'         => 'nullable|string',
            'notes'           => 'nullable|string',
            'force_update'    => 'nullable|boolean',
        ]);

        $result = $this->attendance_service->markAbsentOrExcused($request->all());
        if ($result['status']) {
            return $this->success($result['message'], ['data' => $result['data']]);
        }

        return $this->fail($result['message']);
    }

    /**
     * Bulk Attendance Submission
     */
    public function bulkStore(BulkAttendanceRequest $request)
    {
        $result = $this->attendance_service->bulkStore($request->validated());
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message'], ['count' => $result['count'], 'reload' => true]);
        }

        return $this->fail($result['message']);
    }

    /**
     * Record Secure Child Handover / Pickup
     */
    public function recordPickup(ChildHandoverRequest $request)
    {
        $result = $this->attendance_service->recordPickup($request->validated());
        if ($result['status']) {
            return $this->success($result['message'], ['data' => $result['data']]);
        }

        return $this->fail($result['message']);
    }

    /**
     * Get authorized pickup contacts for a child (AJAX helper)
     */
    public function childPickupContacts($childId)
    {
        try {
            $data = $this->attendance_service->getPickupContactsForChild($childId);
            return response()->json(['status' => true, 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * Store (General Single Form Submit)
     */
    public function store(AttendanceFormRequest $request)
    {
        $result = $this->attendance_service->store($request);
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message'], ['reload' => true]);
        }

        return $this->fail($result['message']);
    }

    /**
     * Update/Correction
     */
    public function update($id, AttendanceFormRequest $request)
    {
        $result = $this->attendance_service->update($id, $request);
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message'], ['reload' => true]);
        }

        return $this->fail($result['message']);
    }

    /**
     * Attendance History Listing
     */
    public function history(Request $request)
    {
        if ($request->isDataTable) {
            return $this->attendance_service->loadHistoryDataTableData();
        }
        return $this->view('attendance.history', $this->attendance_service->loadHistoryViewData());
    }

    /**
     * Pickup & Handover History Listing
     */
    public function pickupHistory(Request $request)
    {
        if ($request->isDataTable) {
            return $this->attendance_service->loadPickupHistoryDataTableData();
        }
        return $this->view('attendance.pickup-history', $this->attendance_service->loadPickupHistoryViewData());
    }

    /**
     * Attendance Reports & Classroom Summaries
     */
    public function reports(Request $request)
    {
        return $this->view('attendance.reports', $this->attendance_service->loadReportsViewData($request));
    }

    /**
     * Delete attendance record
     */
    public function destroy($id)
    {
        $result = $this->attendance_service->destroy($id);
        if ($result['status']) {
            return $this->success($result['message']);
        }

        return $this->fail($result['message']);
    }
}
