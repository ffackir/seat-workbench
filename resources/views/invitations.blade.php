@extends('web::layouts.grids.12')
@section('title', 'Совместные работы Workbench')
@section('full')
<div class="card"><div class="card-header"><h3>Совместные работы · корпорация и альянс</h3></div><div class="card-body">
<p>Передаются только выбранные задачи и планы после согласия участника. Личные запасы, кошельки и остальные работы не открываются. Для появления работ сначала подключите Workbench и выполните синхронизацию.</p>
@if($errors->any())<div class="alert alert-danger">Проверьте поля приглашения.</div>@endif
<form method="post" action="{{ route('workbench.invitations.create') }}">@csrf
<label>Название работы<input class="form-control" name="title" maxlength="160" required></label>
<label>Участник<select class="form-control" name="recipient" required><option value="">Выберите пилота</option>@foreach($candidates as $person)<option value="{{ $person->id }}">{{ $person->main_character?->name ?? $person->name }}</option>@endforeach</select></label>
<label>Условие участия<select class="form-control" name="scope"><option value="corporation">Одна корпорация</option><option value="alliance">Один альянс</option></select></label>
<fieldset><legend>Какие работы открыть</legend>@forelse($choices as $key=>$title)<p><label><input type="checkbox" name="items[]" value="{{ $key }}">{{ $title }}</label></p>@empty<p>Синхронизированных работ пока нет.</p>@endforelse</fieldset>
<button class="btn btn-primary" @if(!count($choices)) disabled @endif>Пригласить участника</button></form></div></div>
<div class="card"><div class="card-header">Приглашения</div><div class="card-body">
@forelse($invitations as $invite)<div class="border p-3 mb-2"><strong>{{ $invite->title }}</strong><p>{{ ['pending'=>'Ожидает ответа','accepted'=>'Принято','declined'=>'Отклонено','revoked'=>'Отозвано'][$invite->status] ?? 'Недоступно' }} · {{ $invite->scope==='corporation'?'Корпорация':'Альянс' }}</p>
<form method="post" action="{{ route('workbench.invitations.respond',$invite->id) }}">@csrf
@if((int)$invite->recipient_user_id===(int)auth()->id() && $invite->status==='pending')<button class="btn btn-primary" name="action" value="accept">Принять</button><button class="btn btn-outline-secondary" name="action" value="decline">Отклонить</button>@endif
@if((int)$invite->owner_user_id===(int)auth()->id() && in_array($invite->status,['pending','accepted']))<button class="btn btn-outline-danger" name="action" value="revoke">Отозвать приглашение</button>@endif
</form></div>@empty<p>Приглашений пока нет.</p>@endforelse
</div></div>
@endsection
