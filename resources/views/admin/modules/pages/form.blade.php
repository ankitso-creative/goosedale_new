@extends('admin.layouts.app')
@section('title', 'Pages')
@section('content')
@include('admin.components.content-form', ['moduleTitle'=>'Pages','routeName'=>'admin.pages','fields'=>['title'=>['Title','text'],'description'=>['Description','textarea']],'immutable'=>['title']])
@endsection
