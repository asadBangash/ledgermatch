<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ConfirmationRequest;
use App\Services\RetailerConfirmationService;
use Illuminate\Http\Request;

class RetailerConfirmationController extends Controller
{
    public function show(string $token)
    {
        $request = ConfirmationRequest::query()->where('token', $token)->with('retailer')->firstOrFail();

        return view('public.confirmation', compact('request'));
    }

    public function submit(string $token, Request $httpRequest, RetailerConfirmationService $service)
    {
        $httpRequest->validate(['transaction_id' => ['required', 'string', 'max:120']]);
        $result = $service->submit($token, $httpRequest->string('transaction_id')->toString());

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }
}