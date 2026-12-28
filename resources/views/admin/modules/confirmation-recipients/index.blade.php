@extends('admin.layouts.app')
@section('title', 'Confirmation recipients')
@section('content')
@include('admin.components.content-index', ['moduleTitle'=>'Confirmation recipients','routeName'=>'admin.confirmation-recipients','labelField'=>'email','hasStatus'=>true])
@endsection
