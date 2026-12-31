@extends('web::layouts.grids.12')
@section('title', 'Подключения Workbench')
@section('full')
<div class="card"><div class="card-header"><h3>Workbench · управление подключениями</h3></div><div class="card-body">
<p>Только для администраторов SeAT. Значения токенов не отображаются. Отзыв блокирует следующий запрос программы; сохранённые на компьютере данные остаются.</p>
<table class="table"><thead><tr><th>Аккаунт SeAT</th><th>Компьютер</th><th>Контрольный пилот</th><th>Корпорация при подключении</th><th>Состояние</th><th></th></tr></thead><tbody>
@foreach($tokens as $token)<tr><td>{{ $token->owner?->name ?? 'Аккаунт недоступен' }}</td><td>{{ $token->label }}</td><td>{{ $token->pilot?->name ?? 'Пилот недоступен' }}</td><td>{{ $token->corporation?->name ?? 'Корпорация недоступна' }}</td><td>{{ $token->revoked_at ? 'Отозван' : ($token->expires_at?->isPast() ? 'Истёк' : 'Активен') }}</td><td>@if(!$token->revoked_at)<form method="post" action="{{ route('workbench.admin.tokens.revoke',$token->id) }}">@csrf<button class="btn btn-outline-danger">Отозвать подключение</button></form>@endif</td></tr>@endforeach
</tbody></table>{{ $tokens->links() }}</div></div>
@endsection
