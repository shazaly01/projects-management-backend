<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Party\StorePartyRequest;
use App\Http\Requests\Party\UpdatePartyRequest;
use App\Http\Resources\Api\PartyResource;
use App\Models\Party;
use Illuminate\Http\Request;

class PartyController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Party::class);

        $query = Party::query();

        // 1. فلترة حسب النوع (مثلاً: ?type=client)
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // 2. بحث بالاسم أو الهاتف (للقوائم السريعة)
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $parties = $query->latest()->paginate(20);

        return PartyResource::collection($parties);
    }

    public function store(StorePartyRequest $request)
    {
        // التخويل والتحقق تم في الـ Request
        $party = Party::create($request->validated());

        return response()->json([
            'message' => 'تم إضافة الجهة بنجاح',
            'data' => new PartyResource($party),
        ], 201);
    }

    public function show(Party $party)
    {
        $this->authorize('view', $party);

        // جلب المشاريع المرتبطة إذا كان عميلاً
        return new PartyResource($party->load('projects'));
    }

    public function update(UpdatePartyRequest $request, Party $party)
    {
        $party->update($request->validated());

        return response()->json([
            'message' => 'تم تحديث بيانات الجهة بنجاح',
            'data' => new PartyResource($party),
        ]);
    }

    public function destroy(Party $party)
    {
        $this->authorize('delete', $party);

        // التحقق قبل الحذف: هل لديه مشاريع أو حركات مالية؟
        if ($party->projects()->exists() || \App\Models\Transaction::where('party_id', $party->id)->exists()) {
             return response()->json([
                'message' => 'لا يمكن حذف هذه الجهة لوجود سجلات مالية أو مشاريع مرتبطة بها.',
            ], 422);
        }

        $party->delete();

        return response()->json([
            'message' => 'تم حذف الجهة بنجاح',
        ]);
    }
}
