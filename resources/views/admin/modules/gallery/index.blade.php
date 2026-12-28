@extends('admin.layouts.app')
@section('title','Media library')
@section('content')
@include('admin.components.asset-index',['routeName'=>'admin.gallery','moduleTitle'=>'Media library','isBooking'=>false])
@endsection