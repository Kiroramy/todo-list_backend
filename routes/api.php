<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\TodoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');

Route::post('/register',AuthController::class . '@register');
Route::post('/login',AuthController::class . '@login');
Route::post('/refresh',AuthController::class . '@refresh');
Route::get('/all-users', AuthController::class . '@allUserData')->middleware('auth:api');
Route::get('/user-data', AuthController::class . '@onlyUserData')->middleware('auth:api');

Route::post('/todo', TodoController::class . '@createTodo')->middleware('auth:api');
Route::get('/todos', TodoController::class . '@getTodos')->middleware('auth:api');
Route::get('/todo/{id}', TodoController::class . '@getTodo')->middleware('auth:api');
//Route::put('/todo/{id}', TodoController::class . '@updateTodo')->middleware('auth:api');
Route::put('/todo/{id}/toggle', TodoController::class . '@updateTodoStatus')->middleware('auth:api');
Route::delete('/delete-todo/{id}', TodoController::class . '@deleteTodo')->middleware('auth:api');
