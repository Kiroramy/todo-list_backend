<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Todo;
use Illuminate\Foundation\Validation\ValidatesRequests;

class TodoController extends Controller
{
    use ValidatesRequests;
    //
    public function getTodos(Request $request)
    {
        $user = $request->user();
        $todos = $user->todos;
        return response()->json($todos);
    }
 public function createTodo(Request $request)
{
    $user = $request->user();

    $validated = $request->validate([
        'title' => 'required|string',
        'description' => 'required|string',
        'is_completed' => 'nullable|boolean',
    ]);

    $todo = new Todo();
    $todo->title = $validated['title'];
    $todo->description = $validated['description'];
    $todo->is_completed = $validated['is_completed'] ?? false;
    $todo->user_id = $user->id;
    $todo->save();

    return response()->json($todo, 201);
}


public function updateTodo(Request $request, $id)
{
    $user = $request->user();

    $todo = Todo::where('id', $id)
        ->where('user_id', $user->id)
        ->first();

    if (!$todo) {
        return response()->json([
            'message' => 'Todo not found'
        ], 404);
    }

    $validated = $request->validate([
        'title' => 'sometimes|required|string',
        'description' => 'sometimes|required|string',
        'is_completed' => 'sometimes|boolean',
    ]);

    $todo->update($validated);

    return response()->json($todo);
}



public function updateTodoStatus(Request $request, $id)
{
    $user = $request->user();

    $todo = Todo::where('id', $id)
        ->where('user_id', $user->id)
        ->first();

    if (!$todo) {
        return response()->json([
            'message' => 'Todo not found'
        ], 404);
    }

    $validated = $request->validate([
        'is_completed' => 'required|boolean',
    ]);

    $todo->is_completed = $validated['is_completed'];
    $todo->save();

    // ✅ رجّع كل التودوز الخاصة بالمستخدم
    $todos = Todo::where('user_id', $user->id)->get();

    return response()->json($todos, 200);
}




public function deleteTodo(Request $request, $id)
{
    $user = $request->user();
    $todo = Todo::where('id', $id)->where('user_id', $user->id)->first();
    if (!$todo) {
        return response()->json(['message' => 'Todo not found'], 404);
    }
    $todo->delete();
    return response()->json(['message' => 'Todo deleted']);
}

    
}
