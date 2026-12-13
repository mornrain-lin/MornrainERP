@extends('layouts.app')

@section('title', '商城 · 优惠券')
@section('desc', '领券中心与管理：满减 / 折扣券模板、前台领取、下单核销')

@section('content')
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-label">可领券</div><div class="kpi-value">{{ $claimable->count() }}</div></div>
        <div class="kpi"><div class="kpi-label">我的券</div><div class="kpi-value">{{ $myCoupons->count() }}</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">领券中心</h2></div>
        <div class="card-body tight">
            @forelse ($claimable as $coupon)
                <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line)">
                    <div>
                        <strong>{{ $coupon->name }}</strong>
                        <span class="badge badge-warn" style="margin-left:8px">{{ $coupon->label() }}</span>
                        <div class="muted small">{{ $coupon->usageText() }}</div>
                    </div>
                    <div style="text-align:right">
                        <div class="muted small">
                            {{ $coupon->total > 0 ? '剩余 ' . max(0, $coupon->total - $coupon->claimed_count) . '/' . $coupon->total : '不限量' }}
                            · 限领 {{ $coupon->per_user_limit }} 张
                        </div>
                        <form method="post" action="{{ route('mall.coupons.claim', $coupon) }}" style="margin-top:4px">
                            @csrf
                            <button class="btn btn-primary btn-sm" type="submit">立即领取</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="empty"><div class="big">🎟</div>暂无可领取的优惠券</div>
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">我的优惠券</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>券</th><th>面额</th><th>规则</th><th>领取时间</th><th>状态</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($myCoupons as $uc)
                        <tr>
                            <td>{{ $uc->coupon?->name ?? '已删除' }} <span class="mono muted">({{ $uc->coupon?->code ?? '—' }})</span></td>
                            <td class="up">{{ $uc->coupon?->label() }}</td>
                            <td class="muted">{{ $uc->coupon?->usageText() }}</td>
                            <td>{{ $uc->claimed_at?->format('Y-m-d H:i') }}</td>
                            <td>
                                @if ($uc->status === 'used')
                                    <span class="badge badge-muted">已使用</span>
                                @elseif ($uc->status === 'expired' || ($uc->coupon && $uc->coupon->isExpired()))
                                    <span class="badge badge-muted">已过期</span>
                                @else
                                    <span class="badge badge-success">可用</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><div class="big">🎟</div>还没有领取过优惠券</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">创建优惠券（管理）</h2></div>
        <div class="card-body">
            <form method="post" action="{{ route('mall.coupons.store') }}" class="form-grid">
                @csrf
                <div class="field"><label>券码（唯一）</label><input name="code" required maxlength="40" placeholder="如 MORNRAIN88"></div>
                <div class="field"><label>名称</label><input name="name" required maxlength="80" placeholder="如 新人立减券"></div>
                <div class="field"><label>类型</label>
                    <select name="type">
                        <option value="fixed">立减（元）</option>
                        <option value="percent">折扣（如 85 = 85 折）</option>
                    </select>
                </div>
                <div class="field"><label>面额 / 折数</label><input name="value" type="number" step="0.01" min="0.01" required></div>
                <div class="field"><label>满 X 可用（0 = 无门槛）</label><input name="min_amount" type="number" step="0.01" min="0" value="0"></div>
                <div class="field"><label>发行量（0 = 不限）</label><input name="total" type="number" min="0" value="0"></div>
                <div class="field"><label>每人限领</label><input name="per_user_limit" type="number" min="1" value="1"></div>
                <div class="field"><label>开始日期</label><input name="starts_at" type="date"></div>
                <div class="field"><label>结束日期</label><input name="ends_at" type="date"></div>
                <div class="field"><label>状态</label>
                    <select name="status">
                        <option value="active">启用</option>
                        <option value="disabled">停用</option>
                    </select>
                </div>
                <div class="field" style="align-self:end">
                    <button class="btn btn-primary" type="submit">创建优惠券</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">券模板（全部）</h2></div>
        <div class="card-body tight">
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr><th>券码</th><th>名称</th><th>面额</th><th>门槛</th><th>领取 / 总量</th><th>有效期</th><th>状态</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($allTemplates ?? [] as $c)
                        <tr>
                            <td class="mono">{{ $c->code }}</td>
                            <td>{{ $c->name }}</td>
                            <td class="up">{{ $c->label() }}</td>
                            <td>{{ $c->min_amount > 0 ? '满 ¥' . number_format($c->min_amount, 0) : '无门槛' }}</td>
                            <td>{{ $c->claimed_count }} / {{ $c->total ?: '∞' }}</td>
                            <td class="muted">{{ $c->starts_at?->format('Y-m-d') }} ~ {{ $c->ends_at?->format('Y-m-d') ?: '长期' }}</td>
                            <td>
                                @if ($c->status === 'active')
                                    <span class="badge badge-success">启用</span>
                                @else
                                    <span class="badge badge-muted">停用</span>
                                @endif
                            </td>
                            <td class="nowrap">
                                <form method="post" action="{{ route('mall.coupons.destroy', $c) }}" style="display:inline" onsubmit="return confirm('确认删除该优惠券模板？')">
                                    @csrf @method('delete')
                                    <button class="btn btn-sm" type="submit">删除</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
