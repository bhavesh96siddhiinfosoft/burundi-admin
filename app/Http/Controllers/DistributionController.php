<?php
namespace App\Http\Controllers;

use App\Models\User;

class DistributionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('distributions.index');
    }

    public function create()
    {
        return view('distributions.create');
    }

    public function waitingLists()
    {
        return view('distributions.waiting_lists');
    }

    public function view($id)
    {
        // The admin who completed a distribution is stored as an id of the panel's users table
        return view('distributions.view')->with('id', $id)->with('adminNames', User::pluck('name', 'id'));
    }
}
