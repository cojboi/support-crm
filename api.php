<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

// Local demonstration with one shared staff token. All sample records are fictional.
Route::middleware('staff')->group(function () {
    Route::get('/tickets', function (Request $request) {
        $filters = $request->validate([
            'state' => ['sometimes', Rule::in(['open', 'assigned', 'resolved'])],
            'priority' => ['sometimes', Rule::in(['normal', 'urgent'])],
        ]);
        return DB::table('tickets')->where($filters)->orderByDesc('id')->paginate(20);
    });

    Route::post('/tickets', function (Request $request) {
        $input = $request->validate([
            'customer' => ['required', 'string', 'max:80'],
            'subject' => ['required', 'string', 'max:150'],
            'priority' => ['required', Rule::in(['normal', 'urgent'])],
        ]);
        $id = DB::table('tickets')->insertGetId($input + [
            'state' => 'open', 'version' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return response()->json(DB::table('tickets')->find($id), 201);
    });

    Route::get('/tickets/{id}', function (int $id) {
        $ticket = DB::table('tickets')->find($id);
        abort_unless($ticket, 404);
        return response()->json($ticket);
    })->whereNumber('id');

    Route::patch('/tickets/{id}', function (Request $request, int $id) {
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'state' => ['required', Rule::in(['assigned', 'resolved', 'open'])],
            'agent' => ['required_if:state,assigned', 'nullable', 'string', 'max:80'],
        ]);
        return DB::transaction(function () use ($id, $data) {
            $ticket = DB::table('tickets')->find($id);
            abort_unless($ticket, 404);
            $next = ['open' => 'assigned', 'assigned' => 'resolved', 'resolved' => 'open'];
            abort_if($next[$ticket->state] !== $data['state'], 409, 'Invalid transition');
            $agent = match ($data['state']) {
                'assigned' => $data['agent'],
                'resolved' => $ticket->agent,
                default => null,
            };
            $updated = DB::table('tickets')->where('id', $id)
                ->where('version', $data['version'])->where('state', $ticket->state)
                ->update([
                    'agent' => $agent, 'state' => $data['state'],
                    'version' => DB::raw('version + 1'), 'updated_at' => now(),
                ]);
            abort_unless($updated, 409, 'Reload ticket before editing');
            return response()->json(DB::table('tickets')->find($id));
        });
    })->whereNumber('id');
});
