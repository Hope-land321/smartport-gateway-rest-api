<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateListeSurveillanceRequest;
use App\Http\Resources\Api\V1\ListeSurveillanceResource;
use App\Models\ListeSurveillance;
use Illuminate\Http\Request;

class ListeSurveillanceController extends Controller
{
    public function index()
    {
        $listes = ListeSurveillance::paginate(15);
        return ListeSurveillanceResource::collection($listes);
    }

    public function store(CreateListeSurveillanceRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $liste = ListeSurveillance::create($data);

        return response()->json(new ListeSurveillanceResource($liste), 201);
    }
}
