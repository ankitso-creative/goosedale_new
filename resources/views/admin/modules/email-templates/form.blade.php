@extends('admin.layouts.app')
@section('title', 'Email templates')
@section('content')
@include('admin.components.content-form', ['moduleTitle'=>'Email templates','routeName'=>'admin.email-templates','fields'=>['title'=>['Title','text'],'subject'=>['Subject','text'],'description'=>['Content','textarea'],'who_receive'=>['Who receives it','text'],'other'=>['When it is received','text']],'immutable'=>[]])
@endsection
