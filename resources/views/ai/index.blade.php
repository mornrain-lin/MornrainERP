@extends('layouts.app')

@section('title', 'AI 经营助手')
@section('desc', '规则式经营洞察 · 异常预警 · 智能建议（本地计算，无外部依赖）')

@section('actions')
    <form method="get" style="display:inline-flex;gap:8px;align-items:center" onsubmit="return false">
        <label class="muted" style="font-size:12px">分析窗口</label>
        <select name="days" onchange="location.href='?days='+this.value">
            <option value="7" @selected($days===7)>近 7 天</option>
            <option value="14" @selected($days===14)>近 14 天</option>
            <option value="30" @selected($days===30)>近 30 天</option>
            <option value="60" @selected($days===60)>近 60 天</option>
            <option value="90" @selected($days===90)>近 90 天</option>
        </select>
    </form>
@endsection

@section('content')
    {{-- 风险概览 + 建议 --}}
    <div class="kpi-grid" style="margin-bottom:16px">
        <div class="kpi kpi-accent amber"><div class="kpi-label">⚠️ 风险信号</div><div class="kpi-value">{{ $totalRisk }}</div></div>
        <div class="kpi kpi-accent"><div class="kpi-label">📉 低库存</div><div class="kpi-value">{{ $ctx['lowStock']->count() }}</div></div>
        <div class="kpi kpi-accent red"><div class="kpi-label">💸 利润异常</div><div class="kpi-value">{{ $ctx['profitAnomalies']->count() }}</div></div>
        <div class="kpi kpi-accent"><div class="kpi-label">⏰ 逾期(应付+应收)</div><div class="kpi-value">{{ $ctx['overduePayables']->count() + $ctx['overdueReceivables']->count() }}</div></div>
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-head"><h2 class="card-title">🤖 智能问答</h2><span class="badge">本地规则式 · 免配置</span></div>
        <div class="card-body">
            <form method="post" action="{{ route('ai.ask', ['days' => $days]) }}" style="display:flex;gap:8px;align-items:center">
                @csrf
                <input type="text" name="question" required maxlength="200" value="{{ old('question', session('ask.question') ?? '') }}"
                       placeholder="试试问：本月毛利如何？哪些商品低于安全库存？应收回款有哪些逾期？近期销售趋势？人力成本占比？"
                       style="flex:1">
                <button type="submit" class="btn">分析</button>
            </form>
            @php $ask = session('ask'); @endphp
            @if ($ask)
                <div style="margin-top:10px;padding:10px 12px;background:var(--bg);border:1px solid var(--line);border-radius:8px">
                    <div class="muted" style="font-size:12px;margin-bottom:4px">Q：{{ $ask['question'] }}</div>
                    <div style="font-size:14px;line-height:1.7">{{ $ask['answer'] }}</div>
                    @if ($ask['rows']->isNotEmpty())
                        <div class="table-wrap" style="margin-top:8px">
                            <table class="tbl">
                                @foreach ($ask['rows'] as $row)
                                    <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                                @endforeach
                            </table>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-head"><h2 class="card-title">🤖 经营建议</h2></div>
        <div class="card-body">
            <ul style="margin:0;padding-left:18px;line-height:2">
                @foreach ($suggestions as $tip)
                    <li>{{ $tip }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- 智能分析：趋势 / 预测 / 收入结构 / 人力成本 --}}
    <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;margin-bottom:16px">
        <div style="flex:2;min-width:460px">
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title">📈 销售趋势（近 {{ $days }} 天逐日营收）</h2>
                    <span class="badge {{ ($trends['growth'] ?? 0) < 0 ? 'badge-warn' : 'badge-ok' }}">
                        后半段较前半段：{{ is_null($trends['growth']) ? '样本不足' : round($trends['growth'], 2) . '%' }}
                    </span>
                </div>
                <div class="card-body tight">
                    <div style="display:flex;gap:2px;align-items:flex-end;height:96px;padding:4px 0;overflow-x:auto">
                        @php $maxRev = max($trends['daily']->max('revenue'), 1); @endphp
                        @forelse ($trends['daily'] as $d)
                            <div title="{{ $d['date'] }}：¥{{ number_format($d['revenue'], 2) }}（{{ $d['count'] }} 单）"
                                 style="flex:1;min-width:14px;background:{{ $d['profit'] < 0 ? 'var(--danger,#e5484d)' : 'var(--primary,#0b6bcb)' }};height:{{ max(3, round($d['revenue'] / $maxRev * 96)) }}px;border-radius:2px 2px 0 0"></div>
                        @empty
                            <div class="empty" style="padding:30px">该窗口暂无有效订单</div>
                        @endforelse
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--muted,#8899aa)">
                        <span>累计营收 <b>¥{{ number_format($trends['total_revenue'], 2) }}</b></span>
                        <span>毛利 <b class="{{ $trends['total_profit'] < 0 ? 'down' : 'up' }}">¥{{ number_format($trends['total_profit'], 2) }}</b></span>
                        <span>日均 <b>¥{{ number_format($trends['avg_revenue'], 2) }}</b></span>
                    </div>
                </div>
            </div>
        </div>

        <div style="flex:1;min-width:300px">
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">🔮 滚动预测</h2></div>
                <div class="card-body">
                    <div class="kpi-grid" style="margin:0">
                        <div class="kpi"><div class="kpi-label">日均营收</div><div class="kpi-value">¥{{ number_format($forecast['daily_avg'], 0) }}</div></div>
                        <div class="kpi kpi-accent"><div class="kpi-label">未来 30 天预测</div><div class="kpi-value">¥{{ number_format($forecast['next30'], 0) }}</div></div>
                        <div class="kpi"><div class="kpi-label">库存资金占用</div><div class="kpi-value">¥{{ number_format($forecast['stock_capital'], 0) }}</div></div>
                        <div class="kpi kpi-accent amber"><div class="kpi-label">低库存缺口</div><div class="kpi-value">{{ $forecast['shortage'] }} 件</div></div>
                    </div>
                    <div class="muted" style="font-size:12px;margin-top:8px">
                        库存资金约相当于 {{ $forecast['capital_ratio'] }} 天销售额（资金周转粗估）。
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;margin-bottom:16px">
        <div style="flex:1;min-width:300px">
            <div class="card">
                <div class="card-head"><h2 class="card-title">🧮 收入结构（近 {{ $days }} 天按渠道）</h2></div>
                <div class="card-body tight">
                    @php $bTotal = max($breakdown->sum('revenue'), 1); @endphp
                    @forelse ($breakdown as $b)
                        <div style="margin-bottom:10px">
                            <div style="display:flex;justify-content:space-between;font-size:13px">
                                <span>{{ $b['source'] }} <span class="muted">({{ $b['count'] }} 单)</span></span>
                                <b>¥{{ number_format($b['revenue'], 2) }} <span class="muted">{{ round($b['revenue'] / $bTotal * 100, 1) }}%</span></b>
                            </div>
                            <div style="height:8px;background:var(--bg,#eef2f7);border-radius:4px;margin-top:4px">
                                <div style="height:8px;width:{{ round($b['revenue'] / $bTotal * 100, 1) }}%;background:var(--primary,#0b6bcb);border-radius:4px"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty" style="padding:12px">该窗口暂无有效订单</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div style="flex:1;min-width:300px">
            <div class="card">
                <div class="card-head"><h2 class="card-title">🧑‍💼 人力成本（{{ $laborCost['period'] }}）</h2></div>
                <div class="card-body">
                    <div class="kpi-grid" style="margin:0">
                        <div class="kpi"><div class="kpi-label">工资净额合计</div><div class="kpi-value">¥{{ number_format($laborCost['total'], 0) }}</div></div>
                        <div class="kpi kpi-accent"><div class="kpi-label">其中已发放</div><div class="kpi-value">¥{{ number_format($laborCost['paid'], 0) }}</div></div>
                        <div class="kpi"><div class="kpi-label">在职人数</div><div class="kpi-value">{{ $laborCost['headcount'] }}</div></div>
                        <div class="kpi kpi-accent amber"><div class="kpi-label">人均</div><div class="kpi-value">¥{{ number_format($laborCost['per_capita'], 0) }}</div></div>
                    </div>
                    <div class="muted" style="font-size:12px;margin-top:8px">
                        工资占近 30 天营收 <b>{{ $laborCost['revenue_ratio'] }}%</b>，可结合招聘/考勤/薪资模块联动分析。
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap">
        <div style="flex:2;min-width:460px">
            {{-- 低库存预警 --}}
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">📦 低库存预警</h2><span class="badge badge-warn">{{ $ctx['lowStock']->count() }}</span></div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>SKU</th><th>商品</th><th>当前库存</th><th>安全库存</th><th>缺口</th></tr></thead>
                            <tbody>
                            @forelse ($ctx['lowStock'] as $p)
                                @php $safe = $p->safety_stock > 0 ? $p->safety_stock : (int) \App\Models\Setting::get('default_safety_stock', 0); @endphp
                                <tr>
                                    <td class="mono">{{ $p->sku }}</td>
                                    <td>{{ $p->name }}</td>
                                    <td class="down">{{ $p->stock }}</td>
                                    <td>{{ $safe }}</td>
                                    <td><b>{{ max(0, $safe - $p->stock) }}</b></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty" style="padding:14px">库存均在安全线以上</div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- 利润异常 --}}
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">📉 利润异常订单（毛利率＜5% 或负利润）</h2></div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>订单号</th><th>收入(CNY)</th><th>成本</th><th>利润</th><th>毛利率</th></tr></thead>
                            <tbody>
                            @forelse ($ctx['profitAnomalies'] as $r)
                                <tr>
                                    <td class="mono">{{ $r['order']->order_no }}</td>
                                    <td>¥{{ number_format($r['revenue'], 2) }}</td>
                                    <td>¥{{ number_format($r['cost'], 2) }}</td>
                                    <td class="{{ $r['profit'] < 0 ? 'down' : 'up' }}"><b>¥{{ number_format($r['profit'], 2) }}</b></td>
                                    <td class="{{ $r['margin'] < 0 ? 'down' : 'up' }}">{{ $r['margin'] }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty" style="padding:14px">未发现低毛利订单</div></td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- 逾期 --}}
            <div class="card">
                <div class="card-head"><h2 class="card-title">⏰ 逾期跟进</h2></div>
                <div class="card-body">
                    <div class="muted" style="font-size:12px;margin-bottom:6px">应付逾期（采购单到期未入库）</div>
                    @forelse ($ctx['overduePayables'] as $po)
                        <div style="font-size:13px;padding:4px 0;border-bottom:1px solid var(--line)">
                            <span class="badge badge-danger">逾期</span> {{ $po->po_no }} · {{ $po->supplier?->name ?? '—' }} · 到期 {{ $po->expected_at?->format('Y-m-d') }} · ¥{{ number_format($po->total_amount,2) }}
                        </div>
                    @empty
                        <div class="empty" style="padding:8px">无应付逾期</div>
                    @endforelse
                    <div class="muted" style="font-size:12px;margin:10px 0 6px">应收逾期（销售单到期未回款）</div>
                    @forelse ($ctx['overdueReceivables'] as $so)
                        <div style="font-size:13px;padding:4px 0;border-bottom:1px solid var(--line)">
                            <span class="badge badge-warn">逾期</span> {{ $so->so_no }} · {{ $so->customer?->name ?? '—' }} · 到期 {{ $so->expected_at?->format('Y-m-d') }} · 未回款 ¥{{ number_format($so->total_amount - $so->paid_amount, 2) }}
                        </div>
                    @empty
                        <div class="empty" style="padding:8px">无应收逾期</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div style="flex:1;min-width:300px">
            {{-- 热销 --}}
            <div class="card" style="margin-bottom:14px">
                <div class="card-head"><h2 class="card-title">🔥 热销 Top</h2></div>
                <div class="card-body tight">
                    @forelse ($ctx['topSellers'] as $i => $row)
                        <div style="display:flex;justify-content:space-between;font-size:13px;padding:5px 0;border-bottom:1px solid var(--line)">
                            <span>{{ $i+1 }}. {{ $row['product']->name }}</span>
                            <b class="up">{{ $row['sold'] }} 件</b>
                        </div>
                    @empty
                        <div class="empty" style="padding:10px">近期无销售</div>
                    @endforelse
                </div>
            </div>
            {{-- 滞销 --}}
            <div class="card">
                <div class="card-head"><h2 class="card-title">🐌 滞销（零销有库存）</h2></div>
                <div class="card-body tight">
                    @forelse ($ctx['slowMovers'] as $p)
                        <div style="display:flex;justify-content:space-between;font-size:13px;padding:5px 0;border-bottom:1px solid var(--line)">
                            <span>{{ $p->name }}</span>
                            <span class="muted">库存 {{ $p->stock }}</span>
                        </div>
                    @empty
                        <div class="empty" style="padding:10px">无滞销商品</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
