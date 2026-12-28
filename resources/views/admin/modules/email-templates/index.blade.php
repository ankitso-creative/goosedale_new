@extends('admin.layouts.app')
@section('title', 'Email templates')
@section('content')
@include('admin.components.content-index', ['moduleTitle'=>'Email templates','routeName'=>'admin.email-templates','labelField'=>'title'])
@endsection
