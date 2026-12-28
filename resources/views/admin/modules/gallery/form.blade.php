@extends('admin.layouts.app')
@section('title','Media library')
@section('content')
@include('admin.components.asset-form',['routeName'=>'admin.gallery','moduleTitle'=>'Media library','isBooking'=>false])
@endsection