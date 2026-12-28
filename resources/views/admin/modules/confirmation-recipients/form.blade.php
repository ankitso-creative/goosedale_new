@extends('admin.layouts.app')
@section('title', 'Confirmation recipients')
@section('content')
@include('admin.components.content-form', ['moduleTitle'=>'Confirmation recipients','routeName'=>'admin.confirmation-recipients','fields'=>['email'=>['Email address','email']],'immutable'=>[]])
@endsection
