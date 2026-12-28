@extends('admin.layouts.app')
@section('title', 'Pages')
@section('content')
@include('admin.components.content-index', ['moduleTitle'=>'Pages','routeName'=>'admin.pages','labelField'=>'title'])
@endsection
