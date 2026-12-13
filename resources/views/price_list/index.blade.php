@extends('layouts.app')

@section('title', '客户价格清单')
@section('desc', '阶梯价：数量越大价越低，未命中回退商品标准价')

@section('actions')
    <form method="get" action="{{ route('price_lists.index') }}" class="inline-form">
        <select name="customer_id" style="width:200px" onchange="this.form.submit()">
            <option value="">选择客户查看清单</option>
            @foreach ($customers as $c)
                <option value="{{ $c->id }}" {{ (int) $customer_id === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
    </form>
    @if ($customer_id)
        <a class="btn btn-primary" href="{{ route('price_lists.resolve', ['customer_id' => $customer_id]) }}">＋ 试算新阶梯</a>
    @endif
@endsection

@section('content')
    @if (! $customer_id)
        <div class="card">
            <div class="card-body"><div class="empty"><div class="big">💰</div>请先选择客户，再维护其价格清单</div></div>
        </div>
    @else
        @foreach ($groups as $group)
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title">{{ $group->product?->sku }} · {{ $group->product?->name }}</h2>
                    <span class="muted">标准价 {{ number_format((float) $group->product?->price, 2) }}</span>
                </div>
                <div class="card-body tight">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>阶梯起订量</th><th>单价</th><th>较标准价</th><th>有效期</th><th>操作</th></tr></thead>
                            <tbody>
                            @foreach ($group->tiers as $tier)
                                <tr>
                                    <td class="mono">≥ {{ $tier->min_qty }}</td>
                                    <td class="mono strong">{{ number_format((float) $tier->price, 2) }}</td>
                                    <td class="muted">
                                        {{ (float) $tier->price < (float) $group->product?->price ? '↓' : '' }}
                                        {{ number_format((float) $group->product?->price - (float) $tier->price, 2) }}
                                    </td>
                                    <td class="mono muted">
                                        {{ $tier->valid_from?->format('Y-m-d') ?? '—' }} ~ {{ $tier->valid_to?->format('Y-m-d') ?? '长期' }}
                                    </td>
                                    <td>
                                        <form method="post" action="{{ route('price_lists.tiers.toggle', $tier) }}" class="inline-form">
                                            @csrf
                                            <button class="btn btn-sm" type="submit">{{ $tier->is_active ? '停用' : '启用' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
@endsection
