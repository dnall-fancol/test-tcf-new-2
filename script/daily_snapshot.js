function plot_bar_chart(div_name, data_arr, chart_title) {
    var plot1b = $.jqplot(div_name, [data_arr], {
        title: chart_title,
        series:[{renderer:$.jqplot.BarRenderer}],
        axesDefaults: {
            tickRenderer: $.jqplot.CanvasAxisTickRenderer ,
            tickOptions: {
                fontFamily: 'Georgia',
                fontSize: '10pt',
                angle: -30
            }
        },
        axes: {
            xaxis: {
                renderer: $.jqplot.CategoryAxisRenderer
            }
        }
    });
}

function plot_time_series_with_info(div_name, data_arr, chart_title, min_date_str, max, Ticks) {
    var plot2 = $.jqplot(div_name, [data_arr], {
        title:chart_title,
        gridPadding:{right:35},
        axes:{
            xaxis:{
                renderer:$.jqplot.DateAxisRenderer,
                tickOptions:{formatString:'%b %#d, %y'},
                min:min_date_str,
                tickInterval:'1 day'
            },
            yaxis: {
                min:0,
                max: max,
                Ticks: Ticks
            }
        },
        series:[{lineWidth:2, markerOptions:{style:'square'}}]
    });
}