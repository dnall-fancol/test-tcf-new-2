<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

if (empty($_REQUEST['project_id'])) {
    die('No project id provided.');
}

$projectsT = new Projects();
$project = $projectsT->fetchById($_REQUEST['project_id']);

if (!$project) {
    die('Project not found.');
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" ng-app="projectEffectApp">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Project Effect Manager</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            #project_effects_tbl { width: auto; }
        </style>
    </head>
<body ng-controller="projectEffectCtrl">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Project Effect Manager - <?php echo $project->code; ?></h5>

            <div>
                <table id="project_effects_tbl">
                    <thead>
                    <tr>
                        <th>Effect Name</th>
                        <th>Created By</th>
                        <th>Created On</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr ng-repeat="effect in project_effects">
                        <td>{{effect.name}}</td>
                        <td>{{effect.username}}</td>
                        <td>{{effect.created_at_formatted}}</td>
                        <td><button ng-click="delete_effect(effect.id, $index)">Delete</button></td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <div>
                <form ng-submit="add_new_effect()">
                    <label>Create new effect</label>
                    <input type="text" ng-model="new_effect_name" placeholder="Effect Name" />

                    <input type="submit" value="Create Effect"/>
                </form>
            </div>
        </div>
    </div>

    <script type="text/javascript" src="../script/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/angularjs/1.2.23/angular.min.js"></script>

    <script type="text/javascript">
        var project_id = <?php echo $project->id ?>;
        var user_id = <?php echo $User->id ?>;

        var effectApp = angular.module('projectEffectApp', []).constant('project_id', project_id).constant('user_id', user_id);
        var effectCtrl = effectApp.controller('projectEffectCtrl', function($scope, $http, project_id, user_id) {
            $scope.project_effects = [];
            $scope.project_id = project_id;
            $scope.user_id = user_id

            $scope.get_effects = function() {
                $http.get('_projectEffectManagerHelper.php?load_effects='+$scope.project_id).success(function(data) {
                    $scope.project_effects = data;
                });
            };

            $scope.delete_effect = function(id, index) {
                $http.get('_projectEffectManagerHelper.php?delete_effect='+id).success(function() {
                    $scope.get_effects();
                });
            };

            $scope.add_new_effect = function() {
                $http.get('_projectEffectManagerHelper.php?add_effect='+encodeURIComponent($scope.new_effect_name)+'&project_id='+$scope.project_id+'&user_id='+$scope.user_id).success(function() {
                    $scope.get_effects();
                    $scope.new_effect_name = '';
                });
            };

            $scope.get_effects();
        });
    </script>
<?php include('../includes/footer.php'); ?>