<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListBooksRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookController extends Controller
{
    public function index(ListBooksRequest $request): AnonymousResourceCollection
    {
        $books = Book::query()
            ->with('categories')
            ->search($request->string('search')->toString())
            ->when($request->enum('status', BookStatus::class), fn($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return BookResource::collection($books);
    }
}
