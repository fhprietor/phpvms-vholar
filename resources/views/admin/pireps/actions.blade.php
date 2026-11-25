@php
    $isOwnPirep = $pirep->user_id === auth()->id();
    $selfApprovalBlocked = $self_approval_blocked ?? false;
@endphp
<table class="table" style="border-style: hidden; margin-bottom: 0; padding:0;background-color:transparent;">
  @if ($selfApprovalBlocked)
    <tr style="border-style: hidden;">
      <td colspan="6" style="padding: 4px 0;">
        <span style="color:#b02a37;">No puedes aprobar tu propio vuelo. Pídele a otro miembro del staff que lo revise.</span>
      </td>
    </tr>
  @endif
  <tr style="border-style: hidden;">
    @if (($pirep->state === PirepState::PENDING || $pirep->state === PirepState::REJECTED) && !$isOwnPirep)
      <td>
        {{ Form::open(['url' => route('admin.pirep.status', [$pirep->id]),
                        'method' => 'post',
                        'name' => 'accept_'.$pirep->id,
                        'id' => $pirep->id.'_accept',
                        'pirep_id' => $pirep->id,
                        'new_status' => PirepState::ACCEPTED,
                        'class' => $on_edit_page ? 'pirep_change_status': 'pirep_submit_status']) }}
        {{ Form::button('Accept', ['type' => 'submit', 'class' => 'btn btn-success']) }}
        {{ Form::close() }}
      </td>
    @elseif (($pirep->state === PirepState::PENDING || $pirep->state === PirepState::REJECTED) && $isOwnPirep)
      <td>
        <span class="text-muted" title="Por separación de funciones no puedes aprobar tu propio vuelo.">Tu propio vuelo</span>
      </td>
    @endif
    @if ($pirep->state === PirepState::PENDING || $pirep->state === PirepState::ACCEPTED)
      <td>
        {{ Form::open(['url' => route('admin.pirep.status', [$pirep->id]),
                        'method' => 'post',
                        'name' => 'reject_'.$pirep->id,
                        'id' => $pirep->id.'_reject',
                        'pirep_id' => $pirep->id,
                        'new_status' => PirepState::REJECTED,
                        'class' => $on_edit_page ? 'pirep_change_status': 'pirep_submit_status']) }}
        {{ Form::button('Reject', ['type' => 'submit', 'class' => 'btn btn-warning']) }}
        {{ Form::close() }}
      </td>
    @endif
    @if ($on_edit_page === false)
      <td>
        <form action="{{ route('admin.pireps.edit', [$pirep->id]) }}">
          <button type="submit" class='btn btn-info'>Edit</button>
        </form>
      </td>
    @endif
    <td>
      <form action="{{ route('frontend.pireps.show', [$pirep->id]) }}" target="_blank">
        <button type="submit" class='btn btn-success'>View</button>
      </form>
    </td>
    <td>
      {{ Form::open(['url' => route('admin.pireps.destroy', [$pirep->id]),
            'method' => 'delete',
            'name' => 'delete_'.$pirep->id,
            'id' => $pirep->id.'_delete',
            ]) }}
        {{ Form::button('Delete', ['type' => 'submit', 'class' => 'btn btn-danger', 'data-vh-confirm' => "¿Eliminar este pirep? Esta acción no se puede deshacer."]) }}
        {{ Form::close() }}
    </td>
  </tr>
</table>
