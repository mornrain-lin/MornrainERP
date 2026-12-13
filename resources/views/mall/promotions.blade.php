@extends('layouts.app')

@section('title', '商城 · 促销活动')
@section('desc', '全场满减 / 折扣活动：时间窗内下单自动应用最优惠方案（与优惠券取大不叠加）')

@section('content')
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">活动总数</div><div class="kpi-value">{{ $list->total() }}</div></div>
        <div class="kpi"><div class="kpi-label">生效中</div><div class="kpi-value">{{ $list->where('status', 'active')->count() }}</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">创建促销活动</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('mall.promotions.store') }}" class="form-grid">
                @csrf
                <div class="field"><label>活动名称</label><input name="name" required maxlength="80" placeholder="如 双十一全场满减"></div>
                <div class="field"><label>类型</label>
                    <select name="type">
                        <option value="full_cut">满减</option>
                        <option value="percent_off">折扣（如 85 = 85 折）</option>
                    </select>
                </div>
                <div class="field"><label>满 X（门槛）</label><input name="threshold" type="number" step="0.01" min="0" required></div>
                <div class="field"><label>减 Y / 折数</label><input name="value" type="number" step="0.01" min="0.01" required></div>
                <div class="field"><label>开始日期</label><input name="starts_at" type="date"></div>
                <div class="field"><label>结束日期</label><input name="ends_at" type="date"></div>
                <div class="field"><label>状态</label>
                    <select name="status">
                        <option value="active">启用</option>
                        <option value="disabled">停用</option>
                    </select>
                </div>
                <div class="field"><label>说明</label><input name="description" maxlength="255" placeholder="活动说明"></div>
                <div class="field" style="align-self:end">
                    <button class="btn btn-primary" type="submit">创建活动</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">活动列表</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>活动</th><th>规则</th><th>有效期</th><th>状态</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse ($list as $p)
                        <tr>
                            <td>{{ $p->name }}
                                @if ($p->description)<div class="muted small">{{ $p->description }}</div>@endif
                            </td>
                            <td class="up">{{ $p->label() }}</td>
                            <td class="muted">{{ $p->starts_at?->format('Y-m-d') }} ~ {{ $p->ends_at?->format('Y-m-d') ?: '长期' }}</td>
                            <td>
                                @if ($p->isActive())
                                    <span class="badge badge-success">生效中</span>
                                @elseif ($p->status === 'active')
                                    <span class="badge badge-warn">未开始/已结束</span>
                                @else
                                    <span class="badge badge-muted">停用</span>
                                @endif
                            </td>
                            <td class="nowrap">
                                <form method="post" action="{{ route('mall.promotions.toggle', $p) }}" style="display:inline">
                                    @csrf
                                    <button class="btn btn-sm" type="submit">{{ $p->status === 'active' ? '停用' : '启用' }}</button>
                                </form>
                                <form method="post" action="{{ route('mall.promotions.destroy', $p) }}" style="display:inline" onsubmit="return confirm('确认删除该促销活动？')">
                                    @csrf @method('delete')
                                    <button class="btn btn-sm" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">🎯</div>还没有促销活动</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
