@extends('layouts.app')

{{-- Lightning AI pages fill the whole screen; the conversation list is their only sidebar and links back to the dashboard. --}}
@section('body-class', 'p3-no-scroll p3-chat-in-shell')
@section('full-screen', true)
@section('full-screen-col', 'col-12')
