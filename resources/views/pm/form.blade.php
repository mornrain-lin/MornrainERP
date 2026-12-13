@extends('layouts.app')

@php($editing = $project->exists)

@section('title', $editing ? '编辑项目 · ' . $project->name : '立项新项目')
@section('desc', $editing ? '修改项目信息与计划' : '登记项目基本信息、计划与预算')

@section('actions')
    <a class="btn" href="{{ route('pm.index') }}">← 返回列表</a>
@endsection

@section('content')
<form method="post" action="{{ $editing ? route('pm.update', $project) : route('pm.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card">
        <div class="card-head"><h2 class="card-title">项目信息</h2></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="field">
                    <label>项目名称 *</label>
                    <input type="text" name="name" maxlength="120" required
                           value="{{ old('name', $project->name) }}" placeholder="如：Q4 新品上架计划">
                </div>
                <div class="field">
                    <label>负责人</label>
                    <select name="owner_id">
                        <option value="">未指定</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected(old('owner_id', $project->owner_id) == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>关联客户</label>
                    <select name="customer_id">
                        <option value="">无</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}" @selected(old('customer_id', $project->customer_id) == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>优先级</label>
                    <select name="priority">
                        @foreach (\App\Models\PmProject::priorityLabels() as $k => $v)
                            <option value="{{ $k }}" @selected(old('priority', $project->priority ?: 'normal') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>开始日期</label>
                    <input type="date" name="start_date"
                           value="{{ old('start_date', $editing && $project->start_date ? $project->start_date->toDateString() : now()->toDateString()) }}">
                </div>
                <div class="field">
                    <label>截止日期</label>
                    <input type="date" name="due_date"
                           value="{{ old('due_date', $editing && $project->due_date ? $project->due_date->toDateString() : '') }}">
                </div>
                <div class="field">
                    <label>项目预算(CNY)</label>
                    <input type="number" name="budget" step="0.01" min="0"
                           value="{{ old('budget', $project->budget) }}" placeholder="0 = 不设预算">
                </div>
            </div>
            <div class="field" style="margin-top:14px">
                <label>项目说明</label>
                <textarea name="remark" rows="3" maxlength="500"
                          placeholder="项目目标、范围、交付物等（选填）">{{ old('remark', $project->remark) }}</textarea>
            </div>
        </div>
    </div>

    <div class="btn-row" style="margin-top:18px">
        <button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '立项项目' }}</button>
        <a class="btn" href="{{ route('pm.index') }}">取消</a>
    </div>
</form>
@endsection
