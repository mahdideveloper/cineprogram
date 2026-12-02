<?php

// Project-scoped production routes (prefix projects/{project}); loaded from web.php.

use App\Http\Controllers\Web\Project as P;
use Illuminate\Support\Facades\Route;

// Script & breakdown
Route::get('script', [P\ScriptController::class, 'index'])->name('scripts.index');
Route::post('script/versions', [P\ScriptController::class, 'storeVersion'])->name('scripts.store');
Route::get('script/versions/{version}', [P\ScriptController::class, 'version'])->name('scripts.version');
Route::post('scenes', [P\ScriptController::class, 'saveScene'])->name('scenes.store');
Route::post('scenes/{scene}', [P\ScriptController::class, 'saveScene'])->name('scenes.update');
Route::delete('scenes/{scene}', [P\ScriptController::class, 'destroyScene'])->name('scenes.destroy');
Route::post('scenes/{scene}/elements', [P\ScriptController::class, 'saveElement'])->name('elements.store');
Route::post('scenes/{scene}/elements/{element}', [P\ScriptController::class, 'saveElement'])->name('elements.update');
Route::delete('elements/{element}', [P\ScriptController::class, 'destroyElement'])->name('elements.destroy');
Route::post('cast', [P\ScriptController::class, 'saveCast'])->name('cast.save');

// Stripboard, call sheet, DPR
Route::get('stripboard', [P\StripboardController::class, 'index'])->name('stripboard.index');
Route::post('stripboard/move', [P\StripboardController::class, 'move'])->name('stripboard.move');
Route::post('days', [P\StripboardController::class, 'storeDay'])->name('days.store');
Route::patch('days/{day}', [P\StripboardController::class, 'updateDay'])->name('days.update');
Route::delete('days/{day}', [P\StripboardController::class, 'destroyDay'])->name('days.destroy');
Route::get('days/{day}/call-sheet', [P\StripboardController::class, 'callSheet'])->name('callsheet.show');
Route::post('days/{day}/publish', [P\StripboardController::class, 'publish'])->name('callsheet.publish');
Route::post('days/{day}/dpr', [P\StripboardController::class, 'saveDpr'])->name('dpr.save');

// Gantt & sprints
Route::get('schedule', [P\ScheduleController::class, 'index'])->name('schedule.index');
Route::post('schedule/tasks', [P\ScheduleController::class, 'saveTask'])->name('schedule.tasks.store');
Route::post('schedule/tasks/{task}', [P\ScheduleController::class, 'saveTask'])->name('schedule.tasks.update');
Route::post('schedule/tasks/{task}/shift', [P\ScheduleController::class, 'shiftTask'])->name('schedule.tasks.shift');
Route::delete('schedule/tasks/{task}', [P\ScheduleController::class, 'destroyTask'])->name('schedule.tasks.destroy');
Route::post('schedule/phases/{phase}', [P\ScheduleController::class, 'savePhase'])->name('schedule.phases.update');
Route::post('sprints', [P\ScheduleController::class, 'saveSprint'])->name('sprints.store');
Route::post('sprints/{sprint}', [P\ScheduleController::class, 'saveSprint'])->name('sprints.update');
Route::delete('sprints/{sprint}', [P\ScheduleController::class, 'destroySprint'])->name('sprints.destroy');

// Call times (آفیش) & attendance
Route::get('call-times', [P\CallTimeController::class, 'index'])->name('calltimes.index');
Route::get('call-times/mine', [P\CallTimeController::class, 'mine'])->name('calltimes.mine');
Route::post('call-times/consent', [P\CallTimeController::class, 'consent'])->name('calltimes.consent');
Route::post('days/{day}/call-times', [P\CallTimeController::class, 'save'])->name('calltimes.save');
Route::get('days/{day}/live', [P\CallTimeController::class, 'live'])->name('calltimes.live');
Route::post('call-times/{callTime}/confirm', [P\CallTimeController::class, 'confirm'])->name('calltimes.confirm');
Route::post('call-times/{callTime}/problem', [P\CallTimeController::class, 'problem'])->name('calltimes.problem');
Route::post('call-times/{callTime}/ping', [P\CallTimeController::class, 'ping'])->middleware('throttle:30,1')->name('calltimes.ping');
Route::post('call-times/{callTime}/check-in', [P\CallTimeController::class, 'checkIn'])->name('calltimes.checkin');

// Budget, expenses, petty cash
Route::get('budget', [P\BudgetController::class, 'index'])->name('budget.index');
Route::post('budget/lines', [P\BudgetController::class, 'saveLine'])->name('budget.lines.store');
Route::post('budget/lines/{line}', [P\BudgetController::class, 'saveLine'])->name('budget.lines.update');
Route::delete('budget/lines/{line}', [P\BudgetController::class, 'destroyLine'])->name('budget.lines.destroy');
Route::post('expenses', [P\BudgetController::class, 'storeExpense'])->name('expenses.store');
Route::post('expenses/{expense}/pay', [P\BudgetController::class, 'pay'])->name('expenses.pay');
Route::delete('expenses/{expense}', [P\BudgetController::class, 'destroyExpense'])->name('expenses.destroy');

// Credits
Route::get('credits', [P\CreditsController::class, 'index'])->name('credits.index');
