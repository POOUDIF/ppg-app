<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Models\DSubAgendaComment;
use App\Models\Employee;
use App\Models\PositionLevel;
use App\Notifications\AgendaCommentNotification;
use Carbon\Carbon;
use ExpoSDK\Expo;
use ExpoSDK\ExpoMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class SubAgendaCommentController extends Controller
{

    private $logName;

    public function __construct()
    {
        $this->logName = 'sub_agenda_comment';
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($id_sub_agenda)
    {
        $comments = DSubAgendaComment::where('id_sub_agenda', $id_sub_agenda)->with(['employee' => function ($query) {
            $query->with(['position_now' => function ($position_now) {
                $position_now->with(['position' => function ($position) {
                    $position->with('department');
                }])->with('branch');
            }])->with(['user' => function ($user) {
                return $user->with('config');
            }]);
        }])->orderBy('created_at', 'desc')->get();

        return response()->json($comments);
    }

    public function indexApi($subAgendaId)
    {
        $comments = DSubAgendaComment::where('id_sub_agenda', $subAgendaId)->with(['employee' => function ($query) {
            $query->with(['position_now' => function ($position_now) {
                $position_now->with(['position' => function ($position) {
                    $position->with('department');
                }])->with('branch');
            }])->with(['user' => function ($user) {
                return $user->with('config');
            }]);
        }])->orderBy('created_at', 'desc');

        return response()->json(['dataComments' => $comments->simplePaginate(4)]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_sub_agenda' => 'required|exists:d_emp_sub_agendas,id',
            'body' => 'required|string',
        ]);

        $comment = DSubAgendaComment::create([
            'id_sub_agenda' => $request->id_sub_agenda,
            'id_employee' => auth()->user()->id_employee,
            'body' => $request->body,
        ]);

        $newComment = DSubAgendaComment::where('id', $comment->id)->with(['subAgenda' => function ($query) {
            $query->with(['agenda' => function ($query) {
                $query->with(['employee' => function ($query) {
                    $query->with('user');
                }]);
            }]);
        }])->with(['employee' => function ($query) {
            $query->with(['position_now' => function ($position_now) {
                $position_now->with(['position' => function ($position) {
                    $position->with('department');
                }])->with('branch');
            }])->with(['user' => function ($user) {
                return $user->with('config');
            }]);;
        }])->first();

        $excludeEmployee = Employee::select('firstname', 'lastname', 'id', 'nik', 'email')->with(['emp_history' => function ($emp_history) {
            return $emp_history
                ->where(function ($q) {
                    $q->where(function ($query) {
                        $query->where('year_started', '<', Carbon::now())
                            ->where('year_finished', '>', Carbon::now());
                    })
                        ->orWhere(function ($query) {
                            $query->where('year_started', '<', Carbon::now())
                                ->where('year_finished', null);
                        });
                });
        }])->whereHas('emp_history', function (Builder $query) {
            $query->whereIn('id_position', [1]);
        })->get('email')->pluck('email');

        $positionLevel = PositionLevel::getAncestorsDescendantsByIdEmployee($request->id_emp_owner_agenda);
        $getEmployeeHistory = PositionLevel::getEmployeeHistory($request->id_emp_owner_agenda);
        if ($positionLevel) {
            $ancestors = $positionLevel->ancestors->pluck('position.positions_now.*')->collapse();
            $ancestors = $ancestors->filter(fn($ancestor) => $ancestor->branch_scope ? in_array($getEmployeeHistory['employee_branch']->id, $ancestor->branch_scope) : true);
            $supervisors = $ancestors->pluck('employee.user') // Assuming you have the nested relationship to pluck the users
                ->filter() // Filter out any null values (in case there's no employee assigned or no user)
                ->flatten() // Flatten the collection since pluck of a nested relationship gives nested arrays
                ->unique(); // Ensure unique users to avoid duplicate notifications

            // Add the agenda owner's user email
            $agendaOwnerUser = $newComment->subAgenda->agenda->employee->user;
            if ($agendaOwnerUser) {
                $supervisors->push($agendaOwnerUser);
            }

            // Exclude specific users by email
            $mailsSpv = $supervisors->filter(function ($user) use ($excludeEmployee, $newComment) {
                // Exclude the specified users and the authenticated user
                return !in_array($user->email, array_merge(
                    $excludeEmployee->toArray(), // Excluded employee emails
                    [$newComment->employee->email] // Authenticated user's email
                ));
            });

            $recipients = $mailsSpv->pluck('email')->toArray();

            //event activity log
            $logMessage = "{$newComment->employee->fullname} has been submitted a new comment (Comment: {$newComment->body})";
            $subjectLog = $newComment->subAgenda;
            $properties = ['key' => 'status', 'value' => 'info'];
            event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

            // notif app
            $detailapprovers = [
                'subject'   => "{$newComment->employee->fullname} has been submitted a new comment",
                'type'     => "info",
                'submission_type' => "Agenda Comment",
                'doc_no' => "New comment has been submitted. Click here for see the details."
            ];

            Notification::send($mailsSpv, new AgendaCommentNotification($newComment, $detailapprovers, route("agenda.sub-agenda.detail", $request->id_sub_agenda), $recipients));


            // notif ke expo
            // $userSupervisors = User::whereIn('id_employee', $supervisors->pluck('id'))->get();
            $userSupervisorPushTokens = $mailsSpv->pluck('pushTokens')->collapse()->filter();
            if ($userSupervisorPushTokens->count() > 0) {
                $expoMessage = (new ExpoMessage([
                    'title' =>  "{$newComment->employee->fullname} commented on {$newComment->subAgenda->agenda->employee->fullname}'s ({$newComment->subAgenda->title}) Sub Agenda",
                    'body' => $newComment->body,
                ]))
                    ->setChannelId('default')
                    ->setBadge(0)
                    ->playSound();

                (new Expo(null, ['verify' => false]))->send($expoMessage)->to($userSupervisorPushTokens->pluck('token')->toArray())->push();
            }
        }

        return response()->json($newComment);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $comment = DSubAgendaComment::findOrFail($id);

        $oldComment = $comment->body;

        if ($comment->id_employee !== auth()->user()->id_employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'body' => 'required|string',
        ]);

        $comment->update([
            'body' => $request->body,
        ]);

        $updatedComment = DSubAgendaComment::where('id', $comment->id)->with('subAgenda')->with(['employee' => function ($query) {
            $query->with(['position_now' => function ($position_now) {
                $position_now->with(['position' => function ($position) {
                    $position->with('department');
                }])->with('branch');
            }])->with(['user' => function ($user) {
                return $user->with('config');
            }]);;
        }])->first();

        //event activity log
        $logMessage = "{$updatedComment->employee->fullname} has been updated a comment (Old Comment: {$oldComment}, Updated Comment: {$updatedComment->body})";
        $subjectLog = $updatedComment->subAgenda;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json($updatedComment);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $comment = DSubAgendaComment::where('id', $id)->with('subAgenda')->with(['employee' => function ($query) {
            $query->with(['position_now' => function ($position_now) {
                $position_now->with(['position' => function ($position) {
                    $position->with('department');
                }])->with('branch');
            }])->with(['user' => function ($user) {
                return $user->with('config');
            }]);;
        }])->first();

        if ($comment->id_employee !== auth()->user()->id_employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        //event activity log
        $logMessage = "{$comment->employee->fullname} has been deleted a comment (Deleted Comment: {$comment->body})";
        $subjectLog = $comment->subAgenda;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        $comment->delete();

        return response()->json(['message' => 'Comment deleted successfully']);
    }
}
