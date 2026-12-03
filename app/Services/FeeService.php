<?php

namespace App\Services;

use App\Models\FeePackageAddon;
use Datatables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * خدمة إعدادات الرسوم والخدمات المقررة (FeeService)
 *
 * تتولى هذه الخدمة إدارة أنواع وبطاقات الرسوم المعرفة في المركز التعليمي:
 * - رسوم التسجيل
 * - خدمات النقل والباص
 * - الأنشطة الإضافية ورسوم المواد والزي المدرسي
 *
 * تضمن هذه الخدمة عدم حذف أي رسم مرتبط بفواتير أو اشتراكات تاريخية، وتوفر آلية إيقاف تفعيل آمنة.
 */
class FeeService extends BaseService
{
    public function __construct()
    {
        parent::__construct();
    }

    public function loadViewData(): array
    {
        $this->pageTitle(__('إعدادات الرسوم والخدمات'));
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('دليل الرسوم'), 'system.fee.index');

        $this->tableColumns([
            __('الكود'),
            __('الاسم بالعربية'),
            __('الاسم بالإنجليزية'),
            __('النوع'),
            __('المبلغ الافتراضي'),
            __('خاضع للضريبة'),
            __('نسبة الضريبة'),
            __('الحالة'),
            __('الخيارات'),
        ]);

        $this->jsColumns([
            'code'           => 'code',
            'name_ar'        => 'name_ar',
            'name_en'        => 'name_en',
            'fee_type'       => 'fee_type',
            'default_amount' => 'default_amount',
            'is_taxable'     => 'is_taxable',
            'tax_rate'       => 'tax_rate',
            'status'         => 'status',
            'action'         => 'action',
        ]);

        return $this->retunData;
    }

    public function loadDataTableData(?Request $request = null)
    {
        $query = FeePackageAddon::select('fee_package_addons.*');

        return Datatables::eloquent($query)
            ->editColumn('fee_type', function ($data) {
                switch ($data->fee_type) {
                    case FeePackageAddon::TYPE_RECURRING_MONTHLY:
                        return '<span class="badge badge-info">' . __('شهري متكرر') . '</span>';
                    case FeePackageAddon::TYPE_ONE_TIME:
                        return '<span class="badge badge-primary">' . __('لمرة واحدة') . '</span>';
                    case FeePackageAddon::TYPE_PER_HOUR:
                        return '<span class="badge badge-secondary">' . __('بالساعة') . '</span>';
                    case FeePackageAddon::TYPE_PER_USE:
                        return '<span class="badge badge-warning">' . __('بالاستخدام') . '</span>';
                    default:
                        return e($data->fee_type);
                }
            })
            ->editColumn('default_amount', function ($data) {
                return number_format($data->default_amount, 2);
            })
            ->editColumn('is_taxable', function ($data) {
                return $data->is_taxable
                    ? '<span class="badge badge-success">' . __('نعم') . '</span>'
                    : '<span class="badge badge-light">' . __('لا') . '</span>';
            })
            ->editColumn('tax_rate', function ($data) {
                return $data->is_taxable ? $data->tax_rate . '%' : '-';
            })
            ->editColumn('status', function ($data) {
                return $data->status === FeePackageAddon::STATUS_ACTIVE
                    ? '<span class="badge badge-success">' . __('نشط') . '</span>'
                    : '<span class="badge badge-danger">' . __('معطل') . '</span>';
            })
            ->addColumn('action', function ($data) {
                $btns = '<div class="btn-group">';
                $btns .= '<a href="' . route('system.fee.edit', $data->id) . '" class="btn btn-sm btn-primary" title="' . __('تعديل') . '"><i class="fa fa-edit"></i></a>';
                $btns .= '<button type="button" class="btn btn-sm btn-danger delete-fee-btn" data-id="' . $data->id . '" title="' . __('حذف') . '"><i class="fa fa-trash"></i></button>';
                $btns .= '</div>';
                return $btns;
            })
            ->escapeColumns([])
            ->make(true);
    }

    public function create(): array
    {
        $this->pageTitle(__('إضافة رسم أو خدمة جديدة'));
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('دليل الرسوم'), 'system.fee.index');
        $this->breadcrumb(__('إضافة جديد'));

        return $this->viewData;
    }

    public function store(array $data): array
    {
        DB::beginTransaction();
        try {
            $data = $this->normalizeTaxFields($data);

            if (empty($data['code'])) {
                $data['code'] = FeePackageAddon::generateUniqueCode();
            }

            $fee = FeePackageAddon::create($data);
            DB::commit();

            return [
                'status'  => true,
                'data'    => $fee,
                'message' => __('تم إضافة الرسم أو الخدمة بنجاح.'),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('فشل إضافة الرسم: ') . $e->getMessage(),
            ];
        }
    }

    public function edit($id): array
    {
        $fee = FeePackageAddon::findOrFail($id);

        $this->pageTitle(__('تعديل الرسم') . ' ' . $fee->name_ar);
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('دليل الرسوم'), 'system.fee.index');
        $this->breadcrumb(__('تعديل'));

        $this->viewData['result'] = $fee;
        return $this->viewData;
    }

    public function update($id, array $data): array
    {
        $fee = FeePackageAddon::findOrFail($id);

        DB::beginTransaction();
        try {
            $data = $this->normalizeTaxFields($data);

            $fee->update($data);
            DB::commit();

            return [
                'status'  => true,
                'data'    => $fee,
                'message' => __('تم تحديث بيانات الرسم بنجاح.'),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('فشل تحديث الرسم: ') . $e->getMessage(),
            ];
        }
    }

    private function normalizeTaxFields(array $data): array
    {
        $data['is_taxable'] = !empty($data['is_taxable']) ? 1 : 0;
        $data['tax_rate'] = $data['is_taxable'] ? (float) ($data['tax_rate'] ?? 0) : 0;

        return $data;
    }

    public function destroy($id): array
    {
        $fee = FeePackageAddon::findOrFail($id);

        // التحقق من عدم ارتباطه بفواتير سابقة
        if ($fee->invoiceItems()->exists() || $fee->subscriptionAddons()->exists()) {
            return [
                'status'  => false,
                'message' => __('لا يمكن حذف هذا الرسم نظراً لاستخدامه في فواتير أو اشتراكات مسجلة. يمكنك تعطيله بدلاً من ذلك.'),
            ];
        }

        $fee->delete();
        return [
            'status'  => true,
            'message' => __('تم حذف الرسم بنجاح.'),
        ];
    }
}
